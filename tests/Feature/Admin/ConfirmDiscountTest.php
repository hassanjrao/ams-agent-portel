<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Models\FlightGroup;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Services\BookingPdf;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * AMS can take a further discount off a booking when it confirms it, on top of the group's own.
 */
class ConfirmDiscountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $this->agent = User::factory()->agent()->create();
    }

    public function test_the_extra_discount_comes_off_the_charge_and_shows_on_the_booking(): void
    {
        $group = FlightGroup::factory()->create(['adult_fare' => 172000, 'discount_per_booking' => 2000]);
        $booking = app(BookingService::class)->hold($this->agent, $group, adults: 3);
        $this->assertSame(514000, $booking->total_amount);

        $this->actingAs($this->admin)->post("/admin/bookings/{$booking->id}/confirm", ['extra_discount' => 6000])
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(2000, $booking->discount_amount);
        $this->assertSame(6000, $booking->extra_discount);
        $this->assertSame(508000, $booking->total_amount);
        $this->assertSame(508000, (int) LedgerEntry::query()->where('booking_id', $booking->id)->value('debit'));

        $this->actingAs($this->agent)->get("/bookings/{$booking->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('booking.extra_discount', 6000)
                ->where('booking.total_amount', 508000));

        $html = view('pdf.booking', app(BookingPdf::class)->data($booking, true))->render();
        $this->assertStringContainsString('Additional discount', $html);
        $this->assertStringContainsString('PKR 508,000', $html);

        // Cancelling refunds what was actually charged.
        app(BookingService::class)->cancel($booking, $this->admin, 'Plans changed');
        $this->assertSame(508000, (int) LedgerEntry::query()->where('booking_id', $booking->id)->sum('credit'));
    }

    public function test_no_discount_by_default_and_never_more_than_the_total(): void
    {
        $group = FlightGroup::factory()->create(['adult_fare' => 100000]);
        $first = app(BookingService::class)->hold($this->agent, $group, adults: 1);
        $second = app(BookingService::class)->hold($this->agent, $group, adults: 1);

        $this->actingAs($this->admin)->post("/admin/bookings/{$first->id}/confirm", ['pnr' => 'ab12cd'])->assertSessionHasNoErrors();
        $this->assertSame(0, $first->fresh()->extra_discount);
        $this->assertSame(100000, $first->fresh()->total_amount);

        $this->actingAs($this->admin)->post("/admin/bookings/{$second->id}/confirm", ['extra_discount' => 150000])
            ->assertSessionHasErrors('extra_discount');
        $this->actingAs($this->admin)->post("/admin/bookings/{$second->id}/confirm", ['extra_discount' => -5])
            ->assertSessionHasErrors('extra_discount');
        $this->assertSame(BookingStatus::OnHold, $second->fresh()->status);
        $this->assertSame(100000, $second->fresh()->total_amount);
    }
}

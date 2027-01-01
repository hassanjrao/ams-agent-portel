<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\FlightGroup;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * There is no cap on agencies: one that signs up after many others books and pays like the first.
 */
class NoAgencyLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_agency_signing_up_after_sixty_others_can_book_and_pay(): void
    {
        Notification::fake();
        Storage::fake('local');

        Agency::factory()->count(60)->create();
        $agent = User::factory()->agent(Agency::factory()->create())->create();
        $group = FlightGroup::factory()->create(['total_seats' => 50]);

        $this->actingAs($agent)->get('/payments')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('canPay', true)
            ->missing('myAgency.locked'));

        $this->actingAs($agent)->post("/groups/{$group->id}/bookings", [
            'adults' => 1, 'children' => 0, 'infants' => 0,
            'passengers' => [['type' => 'adult', 'title' => 'MR', 'given_name' => 'Ali', 'surname' => 'Khan']],
        ])->assertSessionHasNoErrors();

        $bank = BankAccount::query()->create(['bank_name' => 'Meezan Bank', 'account_title' => 'AMS', 'account_number' => '0101']);
        $this->actingAs($agent)->post('/payments', [
            'bank_account_id' => $bank->id, 'amount' => 1000, 'paid_on' => today()->toDateString(),
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::query()->count());
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_admins_see_no_free_plan_notice(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/agencies')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->missing('freePlan'));
    }
}

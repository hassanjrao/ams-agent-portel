<?php

namespace Tests\Feature\Admin;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AMS corrects an agency's details from the agency page.
 */
class EditAgencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => '  Al Noor Travels  ',
            'contact_person' => 'Bilal Ahmed',
            'phone' => '0300 1234567',
            'email' => 'bookings@alnoor.test',
            'city' => 'Multan',
            'country' => 'Pakistan',
            'address' => '',
            ...$overrides,
        ];
    }

    public function test_an_admin_edits_an_agencys_details(): void
    {
        $admin = User::factory()->admin()->create();
        $agency = Agency::factory()->create(['address' => 'Old address']);

        $this->actingAs($admin)->put("/admin/agencies/{$agency->id}", $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $agency->refresh();
        $this->assertSame('Al Noor Travels', $agency->name);
        $this->assertSame('Bilal Ahmed', $agency->contact_person);
        $this->assertSame('0300 1234567', $agency->phone);
        $this->assertSame('bookings@alnoor.test', $agency->email);
        $this->assertSame('Multan', $agency->city);
        $this->assertNull($agency->address);
    }

    public function test_details_are_validated(): void
    {
        $admin = User::factory()->admin()->create();
        $agency = Agency::factory()->create();

        $this->actingAs($admin)->put("/admin/agencies/{$agency->id}", $this->payload(['name' => '', 'phone' => 'call me', 'email' => 'not-an-email']))
            ->assertSessionHasErrors(['name', 'phone', 'email']);

        $this->assertNotSame('', $agency->fresh()->name);
    }

    public function test_an_agent_cannot_edit_an_agency(): void
    {
        $agency = Agency::factory()->create(['name' => 'Original']);
        $agent = User::factory()->agent($agency)->create();

        $this->actingAs($agent)->put("/admin/agencies/{$agency->id}", $this->payload())
            ->assertForbidden();

        $this->assertSame('Original', $agency->fresh()->name);
    }
}

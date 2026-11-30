<?php

namespace Tests\Feature\Admin;

use App\Enums\GroupSourcing;
use App\Enums\GroupStatus;
use App\Models\Airline;
use App\Models\FlightGroup;
use App\Models\GroupType;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The admin groups list: status tabs (Published by default), category tabs and the sidebar,
 * every count leaving its own filter out.
 */
class AdminGroupTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_and_category_tabs_with_counts_published_first(): void
    {
        $admin = User::factory()->admin()->create();
        $umrah = GroupType::factory()->create(['sort_order' => 1]);
        $ksa = GroupType::factory()->create(['sort_order' => 2]);
        $published = FlightGroup::factory()->create(['group_type_id' => $umrah->id]);
        FlightGroup::factory()->create(['group_type_id' => $ksa->id]);
        FlightGroup::factory()->draft()->create(['group_type_id' => $umrah->id]);
        FlightGroup::factory()->create(['group_type_id' => $umrah->id, 'status' => GroupStatus::Closed]);
        // Departed: hidden from every count unless "show departed".
        FlightGroup::factory()->create(['group_type_id' => $umrah->id, 'departure_date' => now()->subDays(3)]);

        $this->actingAs($admin)->get('/admin/groups')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('filters.status', 'published')
                ->has('groups.data', 2)
                ->where('statusCounts', ['all' => 4, 'draft' => 0 + 1, 'published' => 2, 'closed' => 1])
                ->where('categoryCounts.all', 2)
                ->where('categoryCounts.categories.0.count', 1));

        $this->actingAs($admin)->get("/admin/groups?type={$umrah->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('groups.data', 1)
                ->where('groups.data.0.id', $published->id)
                // Status counts follow the category; the category counts follow the status.
                ->where('statusCounts.all', 3)
                ->where('statusCounts.published', 1)
                ->where('categoryCounts.all', 2));

        $this->actingAs($admin)->get('/admin/groups?status=all&past=1')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('groups.data', 5)->where('statusCounts.all', 5));
    }

    public function test_sidebar_filters_airlines_sectors_source_and_suppliers(): void
    {
        $admin = User::factory()->admin()->create();
        $sv = Airline::factory()->create();
        $pa = Airline::factory()->create();
        $supplier = Supplier::factory()->create();
        $a = FlightGroup::factory()->create(['airline_id' => $sv->id, 'sector' => 'MUX-JED-MUX']);
        $b = FlightGroup::factory()->create(['airline_id' => $pa->id, 'sector' => 'MUX-JED-MUX', 'sourcing' => GroupSourcing::Outsourced, 'supplier_id' => $supplier->id]);
        $c = FlightGroup::factory()->create(['airline_id' => $pa->id, 'sector' => 'LHE-JED']);

        $ids = fn (string $q) => collect($this->actingAs($admin)->get("/admin/groups{$q}")->viewData('page')['props']['groups']['data'])->pluck('id')->sort()->values()->all();

        $this->assertSame([$b->id, $c->id], $ids("?airlines[]={$pa->id}"));
        $this->assertSame([$a->id, $b->id], $ids('?sectors[]=MUX-JED-MUX'));
        $this->assertSame([$a->id, $c->id], $ids('?sourcing=direct'));
        $this->assertSame([$b->id], $ids("?suppliers[]={$supplier->id}"));

        $this->actingAs($admin)->get("/admin/groups?airlines[]={$pa->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                // The airline list ignores its own ticks, so both airlines stay listed.
                ->has('options.airlines', 2)
                ->where('options.sourcing', ['all' => 2, 'direct' => 1, 'outsourced' => 1])
                ->where('options.suppliers.0.count', 1));
    }
}

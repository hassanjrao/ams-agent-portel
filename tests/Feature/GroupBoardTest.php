<?php

namespace Tests\Feature;

use App\Enums\GroupStatus;
use App\Models\Airline;
use App\Models\FlightGroup;
use App\Models\GroupType;
use App\Models\User;
use App\Services\GroupListing;
use App\Services\GroupListingPdf;
use App\Support\AirlineLogos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The agents' "Find groups" board: blocks of one airline and route, category tabs with counts,
 * airline and sector checkboxes, a date and a search; its PDF; and airline logos.
 */
class GroupBoardTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private Airline $saudia;

    private Airline $salam;

    private GroupType $umrah;

    private GroupType $ksa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->agent = User::factory()->agent()->create();
        $this->saudia = Airline::factory()->create(['name' => 'Saudia', 'code' => 'SV']);
        $this->salam = Airline::factory()->create(['name' => 'SalamAir', 'code' => 'OV']);
        $this->umrah = GroupType::factory()->create(['name' => 'Umrah Groups', 'sort_order' => 1]);
        $this->ksa = GroupType::factory()->create(['name' => 'KSA One Way', 'sort_order' => 2]);
    }

    private function group(Airline $airline, string $sector, GroupType $type, int $inDays, array $attributes = []): FlightGroup
    {
        $group = FlightGroup::factory()->create([
            'airline_id' => $airline->id, 'group_type_id' => $type->id, 'sector' => $sector,
            'departure_date' => now()->addDays($inDays)->toDateString(), ...$attributes,
        ]);
        [$from, $to] = explode('-', $sector);
        $group->legs()->create([
            'flight_number' => $airline->code.'801', 'origin' => $from, 'destination' => $to,
            'departs_at' => now()->addDays($inDays)->setTime(16, 35), 'arrives_at' => now()->addDays($inDays)->setTime(19, 55), 'sort_order' => 0,
        ]);

        return $group;
    }

    public function test_groups_come_in_blocks_of_one_airline_and_route_soonest_first(): void
    {
        $late = $this->group($this->saudia, 'MUX-JED-MUX', $this->umrah, 30);
        $early = $this->group($this->salam, 'MUX-MCT-JED', $this->ksa, 5);
        $middle = $this->group($this->saudia, 'MUX-JED-MUX', $this->umrah, 10);
        $this->group($this->saudia, 'MUX-JED-MUX', $this->umrah, 40, ['status' => GroupStatus::Closed]);

        $this->actingAs($this->agent)->get('/groups')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('agent/groups/Index')
                ->where('total', 3)
                ->has('blocks', 2)
                ->where('blocks.0.sector', 'MUX-MCT-JED')
                ->where('blocks.0.airline.name', 'SalamAir')
                ->where('blocks.0.groups.0.id', $early->id)
                ->where('blocks.1.sector', 'MUX-JED-MUX')
                ->where('blocks.1.groups.0.id', $middle->id)
                ->where('blocks.1.groups.1.id', $late->id)
                // Tabs count what's on sale in each category; the closed group isn't.
                ->where('categories.0.name', 'Umrah Groups')
                ->where('categories.0.count', 2)
                ->where('categories.1.count', 1));
    }

    public function test_airline_sector_date_search_and_category_filters(): void
    {
        $sv = $this->group($this->saudia, 'MUX-JED-MUX', $this->umrah, 10);
        $svOneWay = $this->group($this->saudia, 'LHE-JED', $this->ksa, 12);
        $ov = $this->group($this->salam, 'MUX-MCT-JED', $this->ksa, 10);

        $ids = fn (string $query) => collect($this->actingAs($this->agent)->get("/groups{$query}")->viewData('page')['props']['blocks'])
            ->flatMap(fn ($b) => array_column($b['groups'], 'id'))->sort()->values()->all();

        $this->assertSame([$sv->id, $svOneWay->id], $ids("?airlines[]={$this->saudia->id}"));
        $this->assertSame([$sv->id, $ov->id], $ids('?sectors[]=MUX-JED-MUX&sectors[]=MUX-MCT-JED'));
        $this->assertSame([$ov->id], $ids("?type={$this->ksa->id}&airlines[]={$this->salam->id}"));
        $this->assertSame([$sv->id, $ov->id], $ids('?date='.now()->addDays(10)->toDateString()));
        $this->assertSame([$ov->id], $ids('?search=mct'));
        $this->assertSame([$sv->id, $svOneWay->id], $ids('?search=saudia'));

        // The sidebar lists what's on sale in the category, with counts, whatever is ticked.
        $this->actingAs($this->agent)->get("/groups?type={$this->ksa->id}&airlines[]={$this->salam->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('options.airlines', 2)
                ->where('options.sectors.0.sector', 'LHE-JED')
                ->where('options.sectors.0.count', 1));
    }

    public function test_the_list_downloads_as_a_pdf_with_the_same_filters(): void
    {
        $this->group($this->saudia, 'MUX-JED-MUX', $this->umrah, 10);
        $this->group($this->salam, 'MUX-MCT-JED', $this->ksa, 10);

        $response = $this->actingAs($this->agent)->get("/groups/pdf?airlines[]={$this->salam->id}")->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('AMS-Group-Tickets_', $response->headers->get('Content-Disposition'));

        $html = view('pdf.groups', app(GroupListingPdf::class)->data(
            app(GroupListing::class)->blocks(app(GroupListing::class)->groups(GroupListing::filters(['airlines' => [$this->salam->id]]))),
            GroupListing::filters(['airlines' => [$this->salam->id]]),
        ))->render();
        $this->assertStringContainsString('MUX-MCT-JED', $html);
        $this->assertStringNotContainsString('MUX-JED-MUX', $html);
    }

    public function test_a_bundled_logo_needs_the_code_and_the_name_to_match(): void
    {
        $this->assertNotNull(AirlineLogos::bundledFor('SV', 'Saudia'));
        $this->assertNotNull(AirlineLogos::bundledFor('sv', ' SAUDIA '));
        $this->assertNotNull(AirlineLogos::bundledFor('PK', 'PIA'));
        // RX is Riyadh Air's code: an airline saved as "South Air" must not get its logo.
        $this->assertNull(AirlineLogos::bundledFor('RX', 'South Air'));
        $this->assertNull(AirlineLogos::bundledFor('ZZ', 'Nowhere Air'));
    }

    public function test_the_migration_gives_existing_airlines_their_logo(): void
    {
        $south = Airline::factory()->create(['name' => 'South Air', 'code' => 'RX']);

        (require database_path('migrations/2026_11_29_100000_add_logos_to_existing_airlines.php'))->up();

        $this->assertMatchesRegularExpression('#^airlines/sv-[a-z0-9]{8}\.png$#', $this->saudia->fresh()->logo_path);
        Storage::disk('public')->assertExists($this->saudia->fresh()->logo_path);
        $this->assertNotNull($this->salam->fresh()->logo_path);
        $this->assertNull($south->fresh()->logo_path);

        $this->group($this->saudia, 'MUX-JED-MUX', $this->umrah, 10);
        $this->actingAs($this->agent)->get('/groups')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('blocks.0.airline.logo', fn ($url) => str_contains((string) $url, '/storage/airlines/sv-')));
    }

    public function test_an_admin_uploads_replaces_and_removes_a_logo(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/airlines', ['name' => 'Gulf Air', 'code' => 'GF', 'is_active' => true])->assertRedirect();
        $gulf = Airline::query()->where('code', 'GF')->sole();
        $this->assertNotNull($gulf->logo_path, 'a known airline gets its bundled logo');

        $old = $gulf->logo_path;
        $this->actingAs($admin)->post("/admin/airlines/{$gulf->id}", [
            '_method' => 'put', 'name' => 'Gulf Air', 'code' => 'GF', 'is_active' => true,
            'logo' => UploadedFile::fake()->image('gulf.png', 400, 160),
        ])->assertSessionHasNoErrors();
        $gulf->refresh();
        $this->assertNotSame($old, $gulf->logo_path);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($gulf->logo_path);

        $this->actingAs($admin)->put("/admin/airlines/{$gulf->id}", ['name' => 'Gulf Air', 'code' => 'GF', 'is_active' => true, 'remove_logo' => true])
            ->assertSessionHasNoErrors();
        $this->assertNull($gulf->fresh()->logo_path);

        $this->actingAs($admin)->post("/admin/airlines/{$gulf->id}", [
            '_method' => 'put', 'name' => 'Gulf Air', 'code' => 'GF',
            'logo' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml'),
        ])->assertSessionHasErrors('logo');
    }
}

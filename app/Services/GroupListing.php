<?php

namespace App\Services;

use App\Models\Airline;
use App\Models\FlightGroup;
use App\Models\GroupType;
use App\Presenters\GroupPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The groups agencies can book, filtered and grouped the way the "Find groups" page and its PDF
 * show them: one block per airline and route (Saudia MUX-JED-MUX, SalamAir MUX-MCT-JED, ...),
 * blocks ordered by their soonest departure, groups inside by departure date.
 */
class GroupListing
{
    // Enough for every group on sale; a page that long is already a lot to scroll.
    public const MAX_GROUPS = 500;

    /**
     * Filters as the page sends them, validated and tidied.
     *
     * @param  array<string, mixed>  $input
     * @return array{type: int|null, airlines: list<int>, sectors: list<string>, date: string|null, search: string|null}
     */
    public static function filters(array $input): array
    {
        $search = trim((string) ($input['search'] ?? ''));

        return [
            'type' => isset($input['type']) && $input['type'] !== '' ? (int) $input['type'] : null,
            'airlines' => array_values(array_unique(array_map('intval', (array) ($input['airlines'] ?? [])))),
            'sectors' => array_values(array_unique(array_map(fn ($s) => strtoupper(trim((string) $s)), (array) ($input['sectors'] ?? [])))),
            'date' => ($input['date'] ?? null) ?: null,
            'search' => $search !== '' ? $search : null,
        ];
    }

    /**
     * Groups on sale matching every filter.
     *
     * @param  array{type: int|null, airlines: list<int>, sectors: list<string>, date: string|null, search: string|null}  $filters
     * @return Collection<int, FlightGroup>
     */
    public function groups(array $filters): Collection
    {
        return $this->base($filters)
            ->when($filters['airlines'], fn (Builder $q, array $ids) => $q->whereIn('airline_id', $ids))
            ->when($filters['sectors'], fn (Builder $q, array $sectors) => $q->whereIn('sector', $sectors))
            ->withSeatsTaken()
            ->with(['airline:id,name,code,logo_path', 'groupType:id,name', 'legs'])
            ->orderBy('departure_date')
            ->orderBy('id')
            ->limit(self::MAX_GROUPS)
            ->get();
    }

    /**
     * The groups in blocks of one airline and route, each group as agencies see it.
     *
     * @param  Collection<int, FlightGroup>  $groups  already ordered by departure
     * @return list<array{key: string, airline: array<string, mixed>, sector: string, groups: list<array<string, mixed>>}>
     */
    public function blocks(Collection $groups): array
    {
        return $groups
            ->groupBy(fn (FlightGroup $g) => "{$g->airline_id}|{$g->sector}")
            ->map(fn (Collection $block, string $key) => [
                'key' => $key,
                'airline' => [...$block->first()->airline->only('name', 'code'), 'logo' => $block->first()->airline->logo_url],
                'sector' => $block->first()->sector,
                'groups' => $block->map(fn (FlightGroup $g) => GroupPresenter::card($g))->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * The category tabs, each with how many groups it has on sale (other filters aside).
     *
     * @return list<array{id: int, name: string, count: int}>
     */
    public function categories(): array
    {
        return GroupType::query()
            ->where('is_active', true)
            ->withCount(['flightGroups as open_count' => fn (Builder $q) => $q->bookable()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (GroupType $t) => ['id' => $t->id, 'name' => $t->name, 'count' => (int) $t->open_count])
            ->all();
    }

    /**
     * The sidebar's airline and route checkboxes: what is on sale in the chosen category, date and
     * search, with how many groups each has. Ticking one doesn't make the others disappear.
     *
     * @param  array{type: int|null, airlines: list<int>, sectors: list<string>, date: string|null, search: string|null}  $filters
     * @return array{airlines: list<array<string, mixed>>, sectors: list<array<string, mixed>>}
     */
    public function options(array $filters): array
    {
        $airlineCounts = $this->base($filters)->selectRaw('airline_id, COUNT(*) AS total')->groupBy('airline_id')->pluck('total', 'airline_id');
        $sectorCounts = $this->base($filters)->selectRaw('sector, COUNT(*) AS total')->groupBy('sector')->orderBy('sector')->pluck('total', 'sector');

        return [
            'airlines' => Airline::query()->whereIn('id', $airlineCounts->keys())->orderBy('name')->get(['id', 'name', 'code', 'logo_path'])
                ->map(fn (Airline $a) => ['id' => $a->id, 'name' => $a->name, 'code' => $a->code, 'logo' => $a->logo_url, 'count' => (int) $airlineCounts[$a->id]])
                ->all(),
            'sectors' => $sectorCounts->map(fn ($total, $sector) => ['sector' => (string) $sector, 'count' => (int) $total])->values()->all(),
        ];
    }

    /**
     * On sale, in the category, on the date and matching the search: everything but the sidebar.
     *
     * @param  array{type: int|null, airlines: list<int>, sectors: list<string>, date: string|null, search: string|null}  $filters
     * @return Builder<FlightGroup>
     */
    private function base(array $filters): Builder
    {
        return FlightGroup::query()
            ->bookable()
            ->when($filters['type'], fn (Builder $q, int $type) => $q->where('group_type_id', $type))
            ->when($filters['date'], fn (Builder $q, string $date) => $q->whereDate('departure_date', $date))
            // "JED", "mux-jed", "SV801" or "saudia": the route, a flight on it, or the airline.
            ->when($filters['search'], fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q
                ->where('sector', 'like', '%'.str_replace(' ', '-', $search).'%')
                ->orWhereHas('legs', fn (Builder $q) => $q->where('flight_number', 'like', '%'.str_replace(' ', '', $search).'%'))
                ->orWhereHas('airline', fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', $search))));
    }
}

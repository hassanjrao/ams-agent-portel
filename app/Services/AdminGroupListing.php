<?php

namespace App\Services;

use App\Enums\GroupSourcing;
use App\Enums\GroupStatus;
use App\Models\Airline;
use App\Models\FlightGroup;
use App\Models\GroupType;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;

/**
 * The admin "Groups" list: status tabs, category tabs and a sidebar (airlines, sectors, source,
 * suppliers). Every count is worked out with all the other filters applied but its own, so a
 * number always says how many groups that choice would show.
 */
class AdminGroupListing
{
    public const STATUSES = ['all', 'published', 'draft', 'closed'];

    /**
     * Filters as the page sends them, tidied. Published is the default tab.
     *
     * @param  array<string, mixed>  $input
     * @return array{status: string, type: int|null, airlines: list<int>, sectors: list<string>, sourcing: string|null, suppliers: list<int>, search: string|null, past: bool}
     */
    public static function filters(array $input): array
    {
        $search = trim((string) ($input['search'] ?? ''));
        $suppliers = array_map('intval', (array) ($input['suppliers'] ?? []));
        // The Suppliers page links here with a single ?supplier=.
        if (! empty($input['supplier'])) {
            $suppliers[] = (int) $input['supplier'];
        }

        return [
            'status' => in_array($input['status'] ?? null, self::STATUSES, true) ? $input['status'] : 'published',
            'type' => isset($input['type']) && $input['type'] !== '' ? (int) $input['type'] : null,
            'airlines' => array_values(array_unique(array_map('intval', (array) ($input['airlines'] ?? [])))),
            'sectors' => array_values(array_unique(array_map(fn ($s) => strtoupper(trim((string) $s)), (array) ($input['sectors'] ?? [])))),
            'sourcing' => in_array($input['sourcing'] ?? null, array_column(GroupSourcing::cases(), 'value'), true) ? $input['sourcing'] : null,
            'suppliers' => array_values(array_unique($suppliers)),
            'search' => $search !== '' ? $search : null,
            'past' => filter_var($input['past'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * Groups matching every filter, for the paginated table.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<FlightGroup>
     */
    public function query(array $filters): Builder
    {
        return $this->base($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int> status => count, plus "all"
     */
    public function statusCounts(array $filters): array
    {
        $counts = $this->base($filters, except: ['status'])
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')
            ->map(fn ($n) => (int) $n);

        return [
            'all' => (int) $counts->sum(),
            ...array_combine(
                array_column(GroupStatus::cases(), 'value'),
                array_map(fn (GroupStatus $s) => (int) ($counts[$s->value] ?? 0), GroupStatus::cases()),
            ),
        ];
    }

    /**
     * Every category (inactive ones too: their groups still need managing), with counts.
     *
     * @param  array<string, mixed>  $filters
     * @return array{all: int, categories: list<array{id: int, name: string, count: int}>}
     */
    public function categoryCounts(array $filters): array
    {
        $counts = $this->base($filters, except: ['type'])
            ->selectRaw('group_type_id, COUNT(*) AS total')->groupBy('group_type_id')->pluck('total', 'group_type_id');

        return [
            'all' => (int) $counts->sum(),
            'categories' => GroupType::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
                ->map(fn (GroupType $t) => ['id' => $t->id, 'name' => $t->name, 'count' => (int) ($counts[$t->id] ?? 0)])
                ->all(),
        ];
    }

    /**
     * The sidebar: airlines, sectors, source and suppliers present in the other filters' results.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function options(array $filters): array
    {
        $airlineCounts = $this->base($filters, except: ['airlines'])
            ->selectRaw('airline_id, COUNT(*) AS total')->groupBy('airline_id')->pluck('total', 'airline_id');
        $sectorCounts = $this->base($filters, except: ['sectors'])
            ->selectRaw('sector, COUNT(*) AS total')->groupBy('sector')->orderBy('sector')->pluck('total', 'sector');
        $sourcingCounts = $this->base($filters, except: ['sourcing', 'suppliers'])
            ->selectRaw('sourcing, COUNT(*) AS total')->groupBy('sourcing')->pluck('total', 'sourcing');
        $supplierCounts = $this->base($filters, except: ['suppliers'])
            ->whereNotNull('supplier_id')
            ->selectRaw('supplier_id, COUNT(*) AS total')->groupBy('supplier_id')->pluck('total', 'supplier_id');

        return [
            'airlines' => Airline::query()->whereIn('id', $airlineCounts->keys())->orderBy('name')->get(['id', 'name', 'code', 'logo_path'])
                ->map(fn (Airline $a) => ['id' => $a->id, 'name' => $a->name, 'code' => $a->code, 'logo' => $a->logo_url, 'count' => (int) $airlineCounts[$a->id]])
                ->all(),
            'sectors' => $sectorCounts->map(fn ($total, $sector) => ['sector' => (string) $sector, 'count' => (int) $total])->values()->all(),
            'sourcing' => [
                'all' => (int) $sourcingCounts->sum(),
                'direct' => (int) ($sourcingCounts[GroupSourcing::Direct->value] ?? 0),
                'outsourced' => (int) ($sourcingCounts[GroupSourcing::Outsourced->value] ?? 0),
            ],
            'suppliers' => Supplier::query()->whereIn('id', $supplierCounts->keys())->orderBy('name')->get(['id', 'name'])
                ->map(fn (Supplier $s) => ['id' => $s->id, 'name' => $s->name, 'count' => (int) $supplierCounts[$s->id]])
                ->all(),
        ];
    }

    /**
     * Every filter applied, except the ones named: a count leaves its own filter out.
     *
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $except
     * @return Builder<FlightGroup>
     */
    private function base(array $filters, array $except = []): Builder
    {
        $use = fn (string $name) => ! in_array($name, $except, true);

        return FlightGroup::query()
            ->when($use('status') && $filters['status'] !== 'all', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($use('type') && $filters['type'], fn (Builder $q) => $q->where('group_type_id', $filters['type']))
            ->when($use('airlines') && $filters['airlines'], fn (Builder $q) => $q->whereIn('airline_id', $filters['airlines']))
            ->when($use('sectors') && $filters['sectors'], fn (Builder $q) => $q->whereIn('sector', $filters['sectors']))
            ->when($use('sourcing') && $filters['sourcing'], fn (Builder $q) => $q->where('sourcing', $filters['sourcing']))
            ->when($use('suppliers') && $filters['suppliers'], fn (Builder $q) => $q->whereIn('supplier_id', $filters['suppliers']))
            ->when($filters['search'], fn (Builder $q, string $search) => $q->where(fn (Builder $q) => $q
                ->where('sector', 'like', '%'.str_replace(' ', '-', $search).'%')
                ->orWhere('supplier_pnr', 'like', "%{$search}%")
                ->orWhereHas('legs', fn (Builder $q) => $q->where('flight_number', 'like', '%'.str_replace(' ', '', $search).'%'))
                ->orWhereHas('airline', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"))))
            // Departed groups are hidden unless asked for: the list is mostly about what's still selling.
            ->unless($filters['past'], fn (Builder $q) => $q->whereDate('departure_date', '>=', today()));
    }
}

<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\FlightGroup;
use App\Presenters\GroupPresenter;
use App\Services\GroupListing;
use App\Services\GroupListingPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function __construct(private GroupListing $listing) {}

    /**
     * Everything on sale in blocks of one airline and route, like a group-ticket board:
     * category tabs, airline and route checkboxes, a departure date and a search box.
     */
    public function index(Request $request): Response
    {
        $filters = GroupListing::filters($this->validatedFilters($request));
        $groups = $this->listing->groups($filters);

        return Inertia::render('agent/groups/Index', [
            'blocks' => $this->listing->blocks($groups),
            'total' => $groups->count(),
            'filters' => $filters,
            'categories' => $this->listing->categories(),
            'options' => $this->listing->options($filters),
        ]);
    }

    /**
     * The same list as a landscape PDF, for an agency to send on to its customers.
     */
    public function pdf(Request $request, GroupListingPdf $pdf): HttpResponse
    {
        $filters = GroupListing::filters($this->validatedFilters($request));
        $blocks = $this->listing->blocks($this->listing->groups($filters));

        return response($pdf->render($blocks, $filters), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf->filename().'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'type' => ['nullable', 'integer'],
            'airlines' => ['nullable', 'array', 'max:50'],
            'airlines.*' => ['integer'],
            'sectors' => ['nullable', 'array', 'max:50'],
            'sectors.*' => ['string', 'max:40'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:40'],
        ]);
    }

    /**
     * One group with its booking form. Only groups on sale can be opened here.
     */
    public function show(Request $request, FlightGroup $flightGroup): Response
    {
        abort_unless($flightGroup->isBookable(), 404);

        $flightGroup->load(['airline:id,name,code,logo_path', 'groupType:id,name', 'legs'])->loadSum(['bookings as seats_taken' => fn ($q) => $q->holdingSeats()], 'seats');

        return Inertia::render('agent/groups/Show', [
            'group' => GroupPresenter::card($flightGroup),
            'infantsTakeSeat' => (bool) config('portal.infants_take_seat'),
        ]);
    }
}

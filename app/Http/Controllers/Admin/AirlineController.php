<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Support\AirlineLogos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AirlineController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/airlines/Index', [
            'airlines' => Airline::query()->withCount('flightGroups')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $airline = Airline::query()->create($this->validated($request));

        // No logo uploaded: use the one shipped for this airline, if its code and name match.
        if (! $this->saveLogo($request, $airline) && ($file = AirlineLogos::bundledFor($airline->code, $airline->name))) {
            $airline->update(['logo_path' => AirlineLogos::storeBundled($airline->code, $file)]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Airline added.']);

        return back();
    }

    public function update(Request $request, Airline $airline): RedirectResponse
    {
        $airline->update($this->validated($request, $airline));

        if (! $this->saveLogo($request, $airline) && $request->boolean('remove_logo')) {
            AirlineLogos::delete($airline->logo_path);
            $airline->update(['logo_path' => null]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Airline updated.']);

        return back();
    }

    /**
     * Store an uploaded logo in place of the airline's current one. False when none was sent.
     */
    private function saveLogo(Request $request, Airline $airline): bool
    {
        if (! $request->hasFile('logo')) {
            return false;
        }

        $old = $airline->logo_path;
        $airline->update(['logo_path' => $request->file('logo')->store(AirlineLogos::DIRECTORY, AirlineLogos::DISK)]);
        AirlineLogos::delete($old);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Airline $airline = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'between:2,3', 'alpha_num', Rule::unique('airlines', 'code')->ignore($airline)],
            'is_active' => ['boolean'],
            // A wide logo on a white or transparent background works best. No SVG: it can carry script.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_logo' => ['boolean'],
        ]);

        return [
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'is_active' => $data['is_active'] ?? true,
        ];
    }
}

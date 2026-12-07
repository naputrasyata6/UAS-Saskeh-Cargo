<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-shipments');

        $locations = Location::withCount(['outboundShipments', 'inboundShipments'])
            ->orderBy('country')
            ->orderBy('city')
            ->paginate(10);

        return view('locations.index', compact('locations'));
    }

    public function create(): View
    {
        Gate::authorize('manage-locations');

        return view('locations.create');
    }

    public function store(Request $request, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-locations');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'type' => ['required', 'in:Port,Airport,Warehouse,Distribution Center'],
            'country' => ['required', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $location = Location::create($validated);

        $auditService->log('CREATE_LOCATION', 'Location', $location->id, null, $location->toArray(), Auth::id(), $request->ip());

        return redirect()->route('locations.index')->with('success', "Location {$location->name} added.");
    }

    public function edit(Location $location): View
    {
        Gate::authorize('manage-locations');

        return view('locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-locations');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', Rule::unique('locations', 'code')->ignore($location->id)],
            'type' => ['required', 'in:Port,Airport,Warehouse,Distribution Center'],
            'country' => ['required', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:60'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $old = $location->toArray();
        $validated['code'] = strtoupper(trim($validated['code']));
        $location->update($validated);

        $auditService->log('UPDATE_LOCATION', 'Location', $location->id, $old, $location->fresh()->toArray(), Auth::id(), $request->ip());

        return redirect()->route('locations.index')->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Request $request, Location $location, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-locations');

        if ($location->outboundShipments()->exists() || $location->inboundShipments()->exists()) {
            return redirect()->route('locations.index')
                ->with('error', "Cannot delete location {$location->name} because it is referenced by existing shipments.");
        }

        $old = $location->toArray();
        $location->delete();

        $auditService->log('DELETE_LOCATION', 'Location', $old['id'], $old, null, Auth::id(), $request->ip());

        return redirect()->route('locations.index')->with('success', "Location {$old['name']} deleted.");
    }

    public function geocode(Request $request, GeocodingService $geocodingService): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $result = $geocodingService->search($query, 5);

        return response()->json($result, $result['success'] ? 200 : 503);
    }
}

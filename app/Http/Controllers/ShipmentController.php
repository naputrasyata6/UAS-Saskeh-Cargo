<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use App\Services\EtaService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService,
        protected EtaService $etaService,
        protected WeatherService $weatherService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $filters = $request->only([
            'search',
            'shipment_number',
            'status',
            'carrier_id',
            'origin_id',
            'destination_id',
            'delayed',
            'date_from',
            'date_to',
            'sort_by',
            'sort_dir',
        ]);

        $shipments = $this->shipmentService->paginateShipments(Auth::user(), $filters, 10);
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('city')->get();
        $statuses = config('saskeh.lifecycle.all_statuses', []);

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'statuses', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $carriers = Carrier::where('status', 'Active')->orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('city')->get();
        $vessels = Vessel::orderBy('name')->get();
        $delayRules = $this->etaService->getRules();

        return view('shipments.create', compact('customers', 'carriers', 'locations', 'vessels', 'delayRules'));
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $shipment = $this->shipmentService->createShipment($validated, Auth::user(), $request->ip());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'vessel',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.creator',
            'exceptions.resolver',
        ]);

        $latest = $shipment->trackingEvents->last();
        $lat = $latest?->latitude ?? $shipment->destination->latitude;
        $lng = $latest?->longitude ?? $shipment->destination->longitude;
        $weather = $this->weatherService->getWeather((float) $lat, (float) $lng);

        $allowedNextStatuses = config("saskeh.lifecycle.transitions.{$shipment->current_status}", []);
        $locations = Location::orderBy('city')->get();
        $exceptionTypes = config('saskeh.exception_types', []);
        $delayRules = $this->etaService->getRules($shipment->delay_threshold_hours > 0 ? $shipment->delay_threshold_hours : null);

        return view('shipments.show', compact(
            'shipment',
            'weather',
            'allowedNextStatuses',
            'locations',
            'exceptionTypes',
            'delayRules'
        ));
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('country')->orderBy('city')->get();
        $vessels = Vessel::orderBy('name')->get();
        $allowedNextStatuses = array_unique(array_merge(
            [$shipment->current_status],
            config("saskeh.lifecycle.transitions.{$shipment->current_status}", [])
        ));

        return view('shipments.edit', compact('shipment', 'customers', 'carriers', 'locations', 'vessels', 'allowedNextStatuses'));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validated();

        $updated = $this->shipmentService->updateShipment($shipment, $validated, Auth::user(), $request->ip());

        return redirect()->route('shipments.show', $updated)
            ->with('success', "Shipment {$updated->shipment_number} updated.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment, Auth::user(), $request->ip());

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$number} deleted.");
    }

    public function addTracking(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validated();

        $this->trackingService->addEvent($shipment, $validated, Auth::user(), $request->ip());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Tracking event recorded for {$shipment->shipment_number}.");
    }

    public function trackingPage(Request $request): View
    {
        $user = Auth::user();
        $shipmentNumber = strtoupper(trim((string) $request->input('shipment_number', '')));

        $query = Shipment::with(['carrier', 'vessel', 'origin', 'destination', 'trackingEvents.location', 'exceptions']);
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $availableShipments = (clone $query)->orderByDesc('updated_at')->limit(12)->get();

        $shipment = null;
        $weather = null;
        $forbidden = false;

        if ($shipmentNumber !== '') {
            $found = Shipment::with(['carrier', 'vessel', 'origin', 'destination', 'trackingEvents.location', 'exceptions'])
                ->where('shipment_number', $shipmentNumber)
                ->first();

            if ($found) {
                if ($user->can('view', $found)) {
                    $shipment = $found;
                } else {
                    $forbidden = true;
                }
            }
        } elseif ($availableShipments->isNotEmpty()) {
            $shipment = $availableShipments->first();
        }

        if ($shipment) {
            $latest = $shipment->trackingEvents->last();
            $lat = $latest?->latitude ?? $shipment->destination->latitude;
            $lng = $latest?->longitude ?? $shipment->destination->longitude;
            $weather = $this->weatherService->getWeather((float) $lat, (float) $lng);
        }

        return view('tracking.index', compact(
            'shipment',
            'shipmentNumber',
            'availableShipments',
            'weather',
            'forbidden'
        ));
    }

    public function mapPage(Request $request): View
    {
        $user = Auth::user();
        $query = Shipment::with(['carrier', 'origin', 'destination', 'trackingEvents', 'latestTrackingEvent']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('current_status', $request->input('status'));
        }

        $shipments = $query->orderByDesc('updated_at')->get();

        $mapRoutes = $shipments->map(function (Shipment $s) {
            $latest = $s->latestTrackingEvent;
            $waypoints = $s->trackingEvents
                ->filter(fn ($ev) => $ev->latitude !== null && $ev->longitude !== null)
                ->map(fn ($ev) => [
                    'status' => $ev->status,
                    'location' => $ev->location_name,
                    'lat' => (float) $ev->latitude,
                    'lng' => (float) $ev->longitude,
                    'time' => $ev->event_time?->format('Y-m-d H:i'),
                    'description' => $ev->description,
                    'is_exception' => (bool) $ev->is_exception,
                ])
                ->values();

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'status' => $s->current_status,
                'carrier' => $s->carrier?->name,
                'cargo_type' => $s->cargo_type,
                'is_delayed' => (bool) $s->is_delayed,
                'delay_hours' => $s->delay_hours,
                'eta' => $s->estimated_arrival?->format('M d, Y H:i'),
                'origin' => [
                    'name' => $s->origin->name,
                    'city' => $s->origin->city,
                    'country' => $s->origin->country,
                    'lat' => (float) $s->origin->latitude,
                    'lng' => (float) $s->origin->longitude,
                ],
                'destination' => [
                    'name' => $s->destination->name,
                    'city' => $s->destination->city,
                    'country' => $s->destination->country,
                    'lat' => (float) $s->destination->latitude,
                    'lng' => (float) $s->destination->longitude,
                ],
                'current' => [
                    'name' => $latest?->location_name ?? $s->origin->name,
                    'lat' => (float) ($latest?->latitude ?? $s->origin->latitude),
                    'lng' => (float) ($latest?->longitude ?? $s->origin->longitude),
                    'status' => $latest?->status ?? $s->current_status,
                    'time' => $latest?->event_time?->format('M d, H:i'),
                ],
                'waypoints' => $waypoints,
            ];
        })->values();

        return view('map.index', compact('shipments', 'mapRoutes'));
    }
}

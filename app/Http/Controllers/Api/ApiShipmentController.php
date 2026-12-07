<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected TrackingService $trackingService
    ) {}

    public function index(Request $request): JsonResponse
    {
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

        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $shipments = $this->shipmentService->paginateShipments($request->user(), $filters, $perPage);

        return response()->json([
            'success' => true,
            'data' => $shipments->items(),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'last_page' => $shipments->lastPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
            ],
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$request->user()->can('create', Shipment::class)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only operators or administrators can create shipments.',
            ], 403);
        }

        $validated = $request->validate([
            'shipment_number' => ['nullable', 'string', 'max:50', 'unique:shipments,shipment_number'],
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'vessel_id' => ['nullable', 'exists:vessels,id'],
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => ['required', 'different:origin_id', 'exists:locations,id'],
            'cargo_type' => ['required', 'string', 'max:150'],
            'transport_mode' => ['nullable', 'in:Sea Freight,Air Freight,Land Transport,Multimodal'],
            'total_packages' => ['required', 'integer', 'min:1'],
            'total_weight' => ['required', 'numeric', 'min:0.1'],
            'total_volume' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date', 'after:expected_departure'],
            'delay_threshold_hours' => ['nullable', 'integer', 'min:0'],
            'special_instructions' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:150'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0'],
        ]);

        $shipment = $this->shipmentService->createShipment($validated, $request->user(), $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data' => $shipment,
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::with([
            'customer',
            'carrier',
            'vessel',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'exceptions',
        ])->find($id);

        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if (!$request->user()->can('view', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You cannot view another customer’s shipment.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $shipment,
        ], 200);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if (!$request->user()->can('update', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only operators or administrators can update shipments.',
            ], 403);
        }

        $validated = $request->validate([
            'customer_id' => ['sometimes', 'exists:users,id'],
            'carrier_id' => ['sometimes', 'exists:carriers,id'],
            'vessel_id' => ['nullable', 'exists:vessels,id'],
            'origin_id' => ['sometimes', 'exists:locations,id'],
            'destination_id' => ['sometimes', 'different:origin_id', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'string', 'max:150'],
            'transport_mode' => ['sometimes', 'in:Sea Freight,Air Freight,Land Transport,Multimodal'],
            'total_packages' => ['sometimes', 'integer', 'min:1'],
            'total_weight' => ['sometimes', 'numeric', 'min:0.1'],
            'total_volume' => ['sometimes', 'numeric', 'min:0'],
            'shipping_cost' => ['sometimes', 'numeric', 'min:0'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date'],
            'estimated_arrival' => ['sometimes', 'date'],
            'current_status' => ['sometimes', 'string'],
            'delay_threshold_hours' => ['sometimes', 'integer', 'min:0'],
            'delay_reason' => ['nullable', 'string', 'max:1000'],
            'special_instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->shipmentService->updateShipment($shipment, $validated, $request->user(), $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => $updated,
        ], 200);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if (!$request->user()->can('delete', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only operators or administrators can delete shipments.',
            ], 403);
        }

        $this->shipmentService->deleteShipment($shipment, $request->user(), $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }

    public function tracking(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::with(['trackingEvents.location', 'origin', 'destination'])->find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if (!$request->user()->can('view', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You cannot view tracking for this shipment.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status,
                'is_delayed' => (bool) $shipment->is_delayed,
                'delay_hours' => $shipment->delay_hours,
                'delay_severity' => $shipment->delay_severity,
                'events' => $shipment->trackingEvents,
            ],
        ], 200);
    }

    public function addTracking(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        if (!$request->user()->can('addTracking', $shipment)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only operators or administrators can add tracking events.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'max:50'],
            'transport_mode' => ['nullable', 'in:SEA,LAND,AIR'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['required', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_time' => ['nullable', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'is_exception' => ['nullable', 'boolean'],
        ]);

        $event = $this->trackingService->addEvent($shipment, $validated, $request->user(), $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event added successfully.',
            'data' => $event,
        ], 201);
    }
}

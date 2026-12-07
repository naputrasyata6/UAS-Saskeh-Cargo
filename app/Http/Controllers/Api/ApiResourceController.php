<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\AuditService;
use App\Services\ExceptionService;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApiResourceController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $shipmentBase = Shipment::query();
        if ($user->isCustomer()) {
            $shipmentBase->where('customer_id', $user->id);
        }

        $totalShipments = (clone $shipmentBase)->count();
        $inTransitCount = (clone $shipmentBase)->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'BOOKED'])->count();
        $deliveredCount = (clone $shipmentBase)->where('current_status', 'DELIVERED')->count();
        $delayedCount = (clone $shipmentBase)->where('is_delayed', true)->count();
        $avgDelayHours = $delayedCount > 0
            ? round((float) (clone $shipmentBase)->where('is_delayed', true)->avg('delay_hours'), 1)
            : 0.0;
        $onTimeRate = $totalShipments > 0
            ? round(((clone $shipmentBase)->where('is_delayed', false)->count() / $totalShipments) * 100, 1)
            : 100.0;

        $exceptionQuery = ShipmentException::query();
        if ($user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        $openExceptionsCount = (clone $exceptionQuery)->where('status', '!=', 'RESOLVED')->count();
        $exceptionStats = (clone $exceptionQuery)
            ->select('exception_type', DB::raw('COUNT(*) as total'))
            ->groupBy('exception_type')
            ->pluck('total', 'exception_type')
            ->toArray();

        $statusCounts = (clone $shipmentBase)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => [
                'total_shipments' => $totalShipments,
                'in_transit_count' => $inTransitCount,
                'delivered_count' => $deliveredCount,
                'delayed_count' => $delayedCount,
                'open_exceptions_count' => $openExceptionsCount,
                'total_carriers' => Carrier::count(),
                'on_time_rate' => $onTimeRate,
                'avg_delay_hours' => $avgDelayHours,
                'status_counts' => $statusCounts,
                'exception_stats' => $exceptionStats,
            ],
        ], 200);
    }
    public function carriers(Request $request): JsonResponse
    {
        $carriers = Carrier::orderBy('name')->paginate(max(1, min(100, (int) $request->input('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $carriers->items(),
            'meta' => [
                'current_page' => $carriers->currentPage(),
                'last_page' => $carriers->lastPage(),
                'per_page' => $carriers->perPage(),
                'total' => $carriers->total(),
            ],
        ], 200);
    }

    public function storeCarrier(Request $request, AuditService $auditService): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only administrators can create carriers.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'type' => ['required', 'in:Ocean,Air,Road,Rail'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'tracking_url_template' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:Active,Inactive'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['status'] = $validated['status'] ?? 'Active';
        $carrier = Carrier::create($validated);

        $auditService->log('API_CREATE_CARRIER', 'Carrier', $carrier->id, null, $carrier->toArray(), $request->user()->id, $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Carrier created.',
            'data' => $carrier,
        ], 201);
    }

    public function locations(Request $request): JsonResponse
    {
        $locations = Location::orderBy('country')->orderBy('city')->paginate(max(1, min(100, (int) $request->input('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => $locations->items(),
            'meta' => [
                'current_page' => $locations->currentPage(),
                'last_page' => $locations->lastPage(),
                'per_page' => $locations->perPage(),
                'total' => $locations->total(),
            ],
        ], 200);
    }

    public function storeLocation(Request $request, AuditService $auditService): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only administrators can create locations.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'unique:locations,code'],
            'type' => ['required', 'in:Port,Airport,Warehouse,Distribution Center'],
            'country' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $location = Location::create($validated);

        $auditService->log('API_CREATE_LOCATION', 'Location', $location->id, null, $location->toArray(), $request->user()->id, $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Location created.',
            'data' => $location,
        ], 201);
    }

    public function shipmentExceptions(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::with('exceptions')->find($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!$request->user()->can('view', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $shipment->exceptions,
        ], 200);
    }

    public function storeException(Request $request, int $id, ExceptionService $exceptionService): JsonResponse
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            return response()->json(['success' => false, 'message' => 'Shipment not found.'], 404);
        }

        if (!$request->user()->can('manageException', $shipment)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $types = config('saskeh.exception_types', []);
        $validated = $request->validate([
            'exception_type' => ['required', Rule::in($types)],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH'],
            'detected_at' => ['nullable', 'date'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $exception = $exceptionService->createException($shipment, $validated, $request->user(), $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Exception created.',
            'data' => $exception,
        ], 201);
    }

    public function updateException(Request $request, int $id, ExceptionService $exceptionService): JsonResponse
    {
        $exception = ShipmentException::with('shipment')->find($id);
        if (!$exception) {
            return response()->json(['success' => false, 'message' => 'Exception not found.'], 404);
        }

        if (!$request->user()->isOperator()) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'severity' => ['nullable', 'in:LOW,MEDIUM,HIGH'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $exceptionService->updateException($exception, $validated, $request->user(), $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Exception updated.',
            'data' => $updated,
        ], 200);
    }

    public function weather(Request $request, WeatherService $weatherService): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $data = $weatherService->getWeather((float) $validated['lat'], (float) $validated['lng']);

        return response()->json([
            'success' => $data['status'] === 'ok',
            'data' => $data,
        ], 200);
    }

    public function geocode(Request $request, GeocodingService $geocodingService): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:150'],
        ]);

        $data = $geocodingService->search($validated['q']);

        return response()->json($data, $data['success'] ? 200 : 503);
    }

    public function notifications(Request $request): JsonResponse
    {
        $notifications = Notification::with('shipment')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ], 200);
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::find($id);
        if (!$notification) {
            return response()->json(['success' => false, 'message' => 'Notification not found.'], 404);
        }

        if ((int) $notification->user_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $notification,
        ], 200);
    }
}

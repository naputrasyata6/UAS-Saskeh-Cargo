<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Services\AuditService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route(Auth::user()->dashboardRouteName());
    }

    public function admin(EtaService $etaService): View
    {
        Gate::authorize('manage-users');

        $totalShipments = Shipment::count();
        $inTransitCount = Shipment::whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'BOOKED'])->count();
        $deliveredCount = Shipment::where('current_status', 'DELIVERED')->count();
        $delayedCount = Shipment::where('is_delayed', true)->count();
        $openExceptionsCount = ShipmentException::where('status', '!=', 'RESOLVED')->count();
        $totalCarriers = Carrier::count();
        $avgDelayHours = $delayedCount > 0
            ? round((float) Shipment::where('is_delayed', true)->avg('delay_hours'), 1)
            : 0.0;
        $onTimeRate = $totalShipments > 0
            ? round((Shipment::where('is_delayed', false)->count() / $totalShipments) * 100, 1)
            : 100.0;

        $statusCounts = Shipment::select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $periodStats = Shipment::select(DB::raw('DATE(expected_departure) as period'), DB::raw('COUNT(*) as total'))
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(fn ($row) => ['period' => (string) $row->period, 'total' => (int) $row->total])
            ->values();

        $exceptionStats = ShipmentException::select('exception_type', DB::raw('COUNT(*) as total'))
            ->groupBy('exception_type')
            ->pluck('total', 'exception_type')
            ->toArray();

        $carrierStats = Carrier::withCount('shipments')
            ->orderByDesc('shipments_count')
            ->get()
            ->map(fn ($c) => ['name' => $c->name, 'code' => $c->code, 'total' => $c->shipments_count]);

        $recentShipments = Shipment::with(['customer', 'carrier', 'origin', 'destination'])
            ->latest()
            ->take(6)
            ->get();

        $recentTracking = TrackingEvent::with(['shipment', 'creator'])
            ->orderByDesc('event_time')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        $recentExceptions = ShipmentException::with(['shipment', 'creator'])
            ->orderByDesc('detected_at')
            ->take(6)
            ->get();

        $recentAudits = AuditLog::with('user')->latest()->take(5)->get();
        $delayRules = $etaService->getRules();

        return view('dashboards.admin', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'totalCarriers',
            'avgDelayHours',
            'onTimeRate',
            'statusCounts',
            'periodStats',
            'exceptionStats',
            'carrierStats',
            'recentShipments',
            'recentTracking',
            'recentExceptions',
            'recentAudits',
            'delayRules'
        ));
    }

    public function operator(): View
    {
        Gate::authorize('manage-shipments');

        $totalShipments = Shipment::count();
        $activeCount = Shipment::whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])->count();
        $delayedCount = Shipment::where('is_delayed', true)->count();
        $openExceptionsCount = ShipmentException::where('status', '!=', 'RESOLVED')->count();

        $managedShipments = Shipment::with(['customer', 'carrier', 'origin', 'destination', 'latestTrackingEvent'])
            ->orderByDesc('updated_at')
            ->paginate(10);

        $delayedShipments = Shipment::with(['customer', 'carrier', 'origin', 'destination'])
            ->where('is_delayed', true)
            ->orderByDesc('delay_hours')
            ->take(6)
            ->get();

        $openExceptions = ShipmentException::with(['shipment'])
            ->where('status', '!=', 'RESOLVED')
            ->orderByDesc('detected_at')
            ->take(6)
            ->get();

        $locations = Location::orderBy('city')->get();
        $carriers = Carrier::where('status', 'Active')->orderBy('name')->get();

        return view('dashboards.operator', compact(
            'totalShipments',
            'activeCount',
            'delayedCount',
            'openExceptionsCount',
            'managedShipments',
            'delayedShipments',
            'openExceptions',
            'locations',
            'carriers'
        ));
    }

    public function customer(): View
    {
        $user = Auth::user();
        $baseQuery = Shipment::where('customer_id', $user->id);

        $totalShipments = (clone $baseQuery)->count();
        $inProgressCount = (clone $baseQuery)->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])->count();
        $deliveredCount = (clone $baseQuery)->where('current_status', 'DELIVERED')->count();
        $delayedCount = (clone $baseQuery)->where('is_delayed', true)->count();

        $recentShipments = Shipment::with(['carrier', 'origin', 'destination', 'latestTrackingEvent', 'openExceptions'])
            ->where('customer_id', $user->id)
            ->latest()
            ->take(8)
            ->get();

        $notifications = Notification::with('shipment')
            ->where('user_id', $user->id)
            ->latest()
            ->take(8)
            ->get();

        return view('dashboards.customer', compact(
            'totalShipments',
            'inProgressCount',
            'deliveredCount',
            'delayedCount',
            'recentShipments',
            'notifications'
        ));
    }

    public function updateDelaySettings(Request $request, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'integer', 'min:0', 'max:720'],
            'delay_low_max_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'delay_medium_max_hours' => ['required', 'integer', 'gt:delay_low_max_hours', 'max:720'],
        ]);

        foreach ($validated as $key => $val) {
            AppSetting::updateOrCreate(
                ['key' => $key],
                [
                    'title' => str_replace('_', ' ', ucfirst($key)),
                    'value' => (string) $val,
                    'is_completed' => true,
                ]
            );
        }

        $auditService->log('UPDATE_DELAY_RULES', 'AppSetting', null, null, $validated, Auth::id(), $request->ip());

        return redirect()->route('admin.dashboard')->with('success', 'Configurable ETA & Delay rules updated.');
    }
}

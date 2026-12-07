<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(protected ExceptionService $exceptionService) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = ShipmentException::with(['shipment.customer', 'creator', 'resolver'])
            ->orderByRaw("CASE status WHEN 'OPEN' THEN 1 WHEN 'INVESTIGATING' THEN 2 WHEN 'RESOLVED' THEN 3 ELSE 4 END")
            ->orderByDesc('detected_at');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('exception_type')) {
            $query->where('exception_type', $request->input('exception_type'));
        }

        $exceptions = $query->paginate(12)->withQueryString();
        $shipments = $user->isOperator()
            ? Shipment::whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])->orderBy('shipment_number')->get()
            : collect();
        $exceptionTypes = config('saskeh.exception_types', []);

        return view('exceptions.index', compact('exceptions', 'shipments', 'exceptionTypes'));
    }

    public function store(StoreExceptionRequest $request): RedirectResponse
    {
        Gate::authorize('manage-exceptions');

        $validated = $request->validated();

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        $this->exceptionService->createException($shipment, $validated, Auth::user(), $request->ip());

        return back()->with('success', "Exception {$validated['exception_type']} logged for {$shipment->shipment_number}.");
    }

    public function update(Request $request, ShipmentException $exception): RedirectResponse
    {
        Gate::authorize('manage-exceptions');

        $validated = $request->validate([
            'status' => ['required', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'severity' => ['nullable', 'in:LOW,MEDIUM,HIGH'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->exceptionService->updateException($exception, $validated, Auth::user(), $request->ip());

        return back()->with('success', "Exception #{$exception->id} updated to {$validated['status']}.");
    }
}

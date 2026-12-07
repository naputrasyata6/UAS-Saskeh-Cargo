<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-shipments');

        $carriers = Carrier::withCount('shipments')->orderBy('name')->paginate(10);

        return view('carriers.index', compact('carriers'));
    }

    public function show(Carrier $carrier): View
    {
        Gate::authorize('manage-shipments');

        $carrier->loadCount('shipments');
        $shipments = $carrier->shipments()
            ->with(['customer', 'origin', 'destination'])
            ->latest()
            ->paginate(10);

        return view('carriers.show', compact('carrier', 'shipments'));
    }

    public function create(): View
    {
        Gate::authorize('manage-carriers');

        return view('carriers.create');
    }

    public function store(Request $request, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-carriers');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'type' => ['required', 'in:Ocean,Air,Road,Rail'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'tracking_url_template' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $carrier = Carrier::create($validated);

        $auditService->log('CREATE_CARRIER', 'Carrier', $carrier->id, null, $carrier->toArray(), Auth::id(), $request->ip());

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} added.");
    }

    public function edit(Carrier $carrier): View
    {
        Gate::authorize('manage-carriers');

        return view('carriers.edit', compact('carrier'));
    }

    public function update(Request $request, Carrier $carrier, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-carriers');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', Rule::unique('carriers', 'code')->ignore($carrier->id)],
            'type' => ['required', 'in:Ocean,Air,Road,Rail'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'tracking_url_template' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        $old = $carrier->toArray();
        $validated['code'] = strtoupper(trim($validated['code']));
        $carrier->update($validated);

        $auditService->log('UPDATE_CARRIER', 'Carrier', $carrier->id, $old, $carrier->fresh()->toArray(), Auth::id(), $request->ip());

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Request $request, Carrier $carrier, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-carriers');

        if ($carrier->shipments()->exists()) {
            return redirect()->route('carriers.index')
                ->with('error', "Cannot delete carrier {$carrier->name} because it is assigned to existing shipments.");
        }

        $old = $carrier->toArray();
        $carrier->delete();

        $auditService->log('DELETE_CARRIER', 'Carrier', $old['id'], $old, null, Auth::id(), $request->ip());

        return redirect()->route('carriers.index')->with('success', "Carrier {$old['name']} deleted.");
    }
}

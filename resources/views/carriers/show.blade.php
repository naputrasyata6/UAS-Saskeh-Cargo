@extends('layouts.app')

@section('title', $carrier->name . ' — Carrier Details — SASKEH CARGO')
@section('page-title', $carrier->name)
@section('page-subtitle', 'Carrier code ' . $carrier->code . ' · ' . $carrier->type . ' Freight')

@section('content')
<div class="space-y-6">
    <div class="card-clean p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-xl font-extrabold text-[#153E75]">{{ $carrier->name }}</h2>
                <span class="px-2.5 py-0.5 rounded-lg bg-[#EAF2FB] text-[#153E75] text-xs font-bold">{{ $carrier->code }}</span>
                <x-status-badge :status="$carrier->status" />
            </div>
            <p class="text-xs text-[#64748B]">
                Mode: <strong class="text-slate-700">{{ $carrier->type }}</strong>
                · Assigned Shipments: <strong class="text-[#153E75]">{{ $carrier->shipments_count }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-2">
            @can('manage-carriers')
                <a href="{{ route('carriers.edit', $carrier) }}" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold">Edit Carrier</a>
            @endcan
            <a href="{{ route('carriers.index') }}" class="btn-secondary px-4 py-2 rounded-xl text-xs font-semibold">Back to Carriers</a>
        </div>
    </div>

    <div class="grid md:grid-cols-3 gap-4">
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Contact Email</div>
            <div class="text-sm font-bold text-[#153E75] mt-1">{{ $carrier->contact_email ?? 'Not configured' }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Contact Phone</div>
            <div class="text-sm font-bold text-[#153E75] mt-1">{{ $carrier->contact_phone ?? 'Not configured' }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Website & Tracking URL</div>
            <div class="text-xs font-semibold text-[#153E75] mt-1 truncate">{{ $carrier->website ?? 'Not specified' }}</div>
            @if($carrier->tracking_url_template)
                <div class="text-[11px] text-[#64748B] mt-0.5 truncate">{{ $carrier->tracking_url_template }}</div>
            @endif
        </div>
    </div>

    <div class="card-clean p-6">
        <h3 class="text-base font-bold text-[#153E75] mb-4">Shipments Handled by {{ $carrier->name }}</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Shipment #</th>
                        <th class="pb-3 font-semibold">Customer</th>
                        <th class="pb-3 font-semibold">Route</th>
                        <th class="pb-3 font-semibold">ETA</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $s)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3 font-bold text-[#153E75]">{{ $s->shipment_number }}</td>
                            <td class="py-3 text-xs text-slate-700">{{ $s->customer?->name }}</td>
                            <td class="py-3 text-xs text-[#64748B]">{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                            <td class="py-3 text-xs">{{ $s->estimated_arrival?->format('M d, Y H:i') }}</td>
                            <td class="py-3"><x-status-badge :status="$s->current_status" /></td>
                            <td class="py-3 text-right">
                                <a href="{{ route('shipments.show', $s) }}" class="text-xs font-semibold text-[#C62828] hover:underline">Inspect →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-xs text-[#64748B]">No shipments assigned to this carrier yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $shipments->links() }}</div>
    </div>
</div>
@endsection

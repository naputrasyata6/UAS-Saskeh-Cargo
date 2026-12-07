@extends('layouts.app')

@section('title', 'Operator Dashboard — SASKEH CARGO')
@section('page-title', 'Logistics Operator Workspace')
@section('page-subtitle', 'Manage active shipments, update tracking milestones, and resolve exceptions')

@section('content')
<div class="space-y-6">
    <!-- Operator KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Managed Shipments</div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $totalShipments }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Active Operational</div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $activeCount }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Delayed Alerts</div>
            <div class="text-2xl font-extrabold text-[#C62828] mt-1">{{ $delayedCount }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Open Exceptions</div>
            <div class="text-2xl font-extrabold text-[#C62828] mt-1">{{ $openExceptionsCount }}</div>
        </div>
    </div>

    <!-- Priority Alerts: Delayed & Exceptions -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#153E75]">Delayed Shipments Attention</h2>
                <a href="{{ route('shipments.index', ['delayed' => 1]) }}" class="text-xs font-semibold text-[#C62828] hover:underline">Filter Delayed →</a>
            </div>
            <div class="space-y-3">
                @forelse($delayedShipments as $d)
                    <div class="p-3.5 rounded-xl bg-red-50/70 border border-red-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-[#153E75]">{{ $d->shipment_number }} · <span class="text-[#C62828]">+{{ $d->delay_hours }}h ({{ $d->delay_severity }})</span></div>
                            <div class="text-xs text-[#64748B]">{{ $d->origin->city }} → {{ $d->destination->city }} · {{ $d->delay_reason ?? 'ETA exceeds expected arrival' }}</div>
                        </div>
                        <a href="{{ route('shipments.show', $d) }}" class="btn-primary px-3 py-1.5 rounded-lg text-xs font-semibold shrink-0">Update</a>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B]">All shipments are currently on schedule.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-6 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#153E75]">Active Exception Queue</h2>
                <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">Manage All →</a>
            </div>
            <div class="space-y-3">
                @forelse($openExceptions as $ex)
                    <div class="p-3.5 rounded-xl bg-[#EAF2FB]/60 border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs text-[#153E75]">{{ $ex->shipment?->shipment_number }}</span>
                                <x-status-badge :status="$ex->status" />
                                <x-status-badge :status="$ex->severity" />
                            </div>
                            <div class="text-xs font-semibold text-slate-700 mt-1">{{ str_replace('_', ' ', $ex->exception_type) }}</div>
                            <p class="text-xs text-[#64748B]">{{ $ex->notes }}</p>
                        </div>
                        <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="flex items-center gap-1.5 shrink-0">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="px-2 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-[#153E75]">
                                <option value="OPEN" @selected($ex->status === 'OPEN')>OPEN</option>
                                <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <button type="submit" class="btn-secondary px-2.5 py-1.5 rounded-lg text-xs font-semibold">Save</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B]">No open exceptions in queue.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Managed Shipments Table -->
    <div class="card-clean p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-[#153E75]">Operational Shipments</h2>
                <p class="text-xs text-[#64748B]">Select a shipment to log a tracking milestone, edit route, or manage exceptions.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('shipments.create') }}" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i> Add Shipment
                </a>
                <a href="{{ route('exceptions.index') }}" class="btn-secondary px-4 py-2 rounded-xl text-xs font-semibold">Log Exception</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Shipment #</th>
                        <th class="pb-3 font-semibold">Customer</th>
                        <th class="pb-3 font-semibold">Route</th>
                        <th class="pb-3 font-semibold">ETA</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($managedShipments as $s)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3 font-bold text-[#153E75]">{{ $s->shipment_number }}</td>
                            <td class="py-3 text-xs text-slate-700">{{ $s->customer?->name }}</td>
                            <td class="py-3 text-xs text-[#64748B]">{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                            <td class="py-3 text-xs">
                                <div>{{ $s->estimated_arrival?->format('M d, H:i') }}</div>
                                @if($s->is_delayed)
                                    <span class="text-[11px] font-semibold text-[#C62828]">+{{ $s->delay_hours }}h delayed</span>
                                @endif
                            </td>
                            <td class="py-3"><x-status-badge :status="$s->current_status" /></td>
                            <td class="py-3 text-right space-x-2">
                                <a href="{{ route('shipments.show', $s) }}" class="text-xs font-semibold text-[#153E75] hover:text-[#C62828]">Track & Manage</a>
                                @if(!$s->isTerminal())
                                    <a href="{{ route('shipments.edit', $s) }}" class="text-xs font-semibold text-[#64748B] hover:text-[#153E75]">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $managedShipments->links() }}</div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Customer Dashboard — SASKEH CARGO')
@section('page-title', 'My Cargo Portal')
@section('page-subtitle', 'Track your active consignments, estimated arrival times, and shipping alerts')

@section('content')
<div class="space-y-6">
    <!-- Customer KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">My Total Shipments</div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $totalShipments }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">In Progress</div>
            <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $inProgressCount }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Delivered</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $deliveredCount }}</div>
        </div>
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Delayed</div>
            <div class="text-2xl font-extrabold text-[#C62828] mt-1">{{ $delayedCount }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Customer Shipments -->
        <div class="lg:col-span-8 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#153E75]">My Recent Shipments</h2>
                <a href="{{ route('shipments.index') }}" class="btn-secondary px-3 py-1.5 rounded-lg text-xs font-semibold">All My Shipments</a>
            </div>
            <div class="space-y-3">
                @forelse($recentShipments as $s)
                    <div class="p-4 rounded-xl border border-slate-200 hover:border-[#153E75]/40 bg-white transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <span class="font-bold text-[#153E75]">{{ $s->shipment_number }}</span>
                                <x-status-badge :status="$s->current_status" />
                                @if($s->is_delayed)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-[#C62828] border border-red-200">+{{ $s->delay_hours }}h ({{ $s->delay_severity }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-700 font-medium mt-1">{{ $s->cargo_type }} · {{ $s->origin->city }} → {{ $s->destination->city }}</div>
                            <div class="text-xs text-[#64748B] mt-0.5">
                                Current: {{ $s->latestTrackingEvent?->location_name ?? $s->origin->name }} · ETA: {{ $s->estimated_arrival?->format('M d, Y H:i') }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('shipments.show', $s) }}" class="btn-primary px-3.5 py-2 rounded-xl text-xs font-semibold">Timeline & Map</a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-[#64748B]">You do not have any shipments registered yet.</p>
                @endforelse
            </div>
        </div>

        <!-- Customer Notifications -->
        <div class="lg:col-span-4 card-clean p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-[#153E75]">Shipping Notifications</h2>
                <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#C62828] hover:underline">View All</a>
            </div>
            <div class="space-y-3">
                @forelse($notifications as $n)
                    <div class="p-3.5 rounded-xl {{ $n->is_read ? 'bg-[#F5F7FA]' : 'bg-[#EAF2FB] border border-blue-200' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#153E75]">{{ $n->title }}</span>
                            <span class="text-[10px] text-[#64748B]">{{ $n->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-[#64748B] mt-1">{{ $n->message }}</p>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B]">No notifications yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

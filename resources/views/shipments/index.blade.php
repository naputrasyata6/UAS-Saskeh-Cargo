@extends('layouts.app')

@section('title', 'Shipments — SASKEH CARGO')
@section('page-title', 'Shipment Management')
@section('page-subtitle', 'Search, filter, sort, and manage cargo consignments')

@section('content')
<div class="space-y-6">
    <!-- Advanced Search & Filter Card -->
    <div class="card-clean p-5">
        <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Search Shipment</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Shipment #, Customer, Carrier, Origin, Dest..."
                       class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Carrier</label>
                <select name="carrier_id" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">All Carriers</option>
                    @foreach($carriers as $c)
                        <option value="{{ $c->id }}" @selected(($filters['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Delay Status</label>
                <select name="delayed" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">All</option>
                    <option value="1" @selected(($filters['delayed'] ?? '') === '1')>Delayed Only</option>
                    <option value="0" @selected(($filters['delayed'] ?? '') === '0')>On-Time Only</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Origin Hub</label>
                <select name="origin_id" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">All Origins</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(($filters['origin_id'] ?? '') == $loc->id)>{{ $loc->city }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Destination Hub</label>
                <select name="destination_id" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">All Destinations</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(($filters['destination_id'] ?? '') == $loc->id)>{{ $loc->city }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full px-2.5 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full px-2.5 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Sort By</label>
                    <select name="sort_by" class="w-full px-2.5 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                        <option value="created_at" @selected(($filters['sort_by'] ?? 'created_at') === 'created_at')>Newest</option>
                        <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>Shipment #</option>
                        <option value="expected_arrival" @selected(($filters['sort_by'] ?? '') === 'expected_arrival')>Expected Arrival</option>
                        <option value="delay_hours" @selected(($filters['sort_by'] ?? '') === 'delay_hours')>Delay Hours</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Order</label>
                    <select name="sort_dir" class="w-full px-2.5 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                        <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>DESC</option>
                        <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>ASC</option>
                    </select>
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-2 pt-2">
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-secondary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5">
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i> Apply Filters
                    </button>
                    <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">Reset</a>
                </div>
                @can('create', \App\Models\Shipment::class)
                    <a href="{{ route('shipments.create') }}" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5">
                        <i data-lucide="plus" class="w-4 h-4"></i> Create Shipment
                    </a>
                @endcan
            </div>
        </form>
    </div>

    <!-- Shipments Table -->
    <div class="card-clean p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Shipment #</th>
                        <th class="pb-3 font-semibold">Customer & Cargo</th>
                        <th class="pb-3 font-semibold">Origin → Destination</th>
                        <th class="pb-3 font-semibold">Carrier</th>
                        <th class="pb-3 font-semibold">Schedule & ETA</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $s)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3.5 font-bold text-[#153E75]">
                                <a href="{{ route('shipments.show', $s) }}" class="hover:text-[#C62828]">{{ $s->shipment_number }}</a>
                                <div class="text-[11px] font-normal text-[#64748B]">{{ number_format($s->total_weight, 1) }} kg · {{ $s->total_volume }} m³</div>
                            </td>
                            <td class="py-3.5">
                                <div class="font-medium text-slate-800 text-xs">{{ $s->customer?->name }}</div>
                                <div class="text-xs text-[#64748B]">{{ $s->cargo_type }}</div>
                            </td>
                            <td class="py-3.5 text-xs text-slate-700">
                                {{ $s->origin->city }} ({{ $s->origin->code }}) → {{ $s->destination->city }} ({{ $s->destination->code }})
                            </td>
                            <td class="py-3.5 text-xs text-[#64748B]">
                                <div class="font-semibold text-[#153E75]">{{ $s->carrier->name }}</div>
                                <div>{{ $s->transport_mode }}</div>
                            </td>
                            <td class="py-3.5 text-xs">
                                <div>ETA: <span class="font-semibold text-[#153E75]">{{ $s->estimated_arrival?->format('M d, H:i') }}</span></div>
                                @if($s->is_delayed)
                                    <span class="text-[11px] font-bold text-[#C62828]">Delayed +{{ $s->delay_hours }}h ({{ $s->delay_severity }})</span>
                                @else
                                    <span class="text-[11px] text-emerald-600 font-medium">On Time</span>
                                @endif
                            </td>
                            <td class="py-3.5"><x-status-badge :status="$s->current_status" /></td>
                            <td class="py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('shipments.show', $s) }}" class="px-2.5 py-1 rounded-lg bg-[#EAF2FB] text-[#153E75] text-xs font-semibold hover:bg-blue-100">View</a>
                                @can('update', $s)
                                    @if(!$s->isTerminal())
                                        <a href="{{ route('shipments.edit', $s) }}" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">Edit</a>
                                    @endif
                                @endcan
                                @can('delete', $s)
                                    <form method="POST" action="{{ route('shipments.destroy', $s) }}" class="inline" onsubmit="return confirm('Delete shipment {{ $s->shipment_number }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-[#C62828] text-xs font-semibold hover:bg-red-100">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-sm text-[#64748B]">No shipments match your filter criteria.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $shipments->links() }}</div>
    </div>
</div>
@endsection

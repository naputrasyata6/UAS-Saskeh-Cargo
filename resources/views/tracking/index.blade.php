@extends('layouts.app')

@section('title', 'Shipment Tracking — SASKEH CARGO')
@section('page-title', 'Shipment Tracking')
@section('page-subtitle', 'Search by shipment number to inspect live status, chronological timeline, and route')

@section('content')
<div class="space-y-6">
    <!-- Search Bar -->
    <div class="card-clean p-5">
        <form method="GET" action="{{ route('tracking.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="shipment_number" value="{{ $shipmentNumber }}" placeholder="Enter Shipment Number (e.g. SKH-2026-1001)"
                   class="flex-1 px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm font-semibold text-[#153E75]">
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold inline-flex items-center justify-center gap-2">
                <i data-lucide="search" class="w-4 h-4"></i> Search Shipment
            </button>
        </form>
        @if($availableShipments->isNotEmpty())
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-[#64748B] font-medium">Quick Select:</span>
                @foreach($availableShipments as $item)
                    <a href="{{ route('tracking.index', ['shipment_number' => $item->shipment_number]) }}"
                       class="px-2.5 py-1 rounded-lg font-semibold transition {{ $shipment?->id === $item->id ? 'bg-[#153E75] text-white' : 'bg-[#EAF2FB] text-[#153E75] hover:bg-blue-100' }}">
                        {{ $item->shipment_number }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if($forbidden)
        <div class="card-clean p-8 border-red-200 text-center">
            <h2 class="text-lg font-bold text-[#C62828]">Access Denied</h2>
            <p class="text-sm text-[#64748B] mt-1">You are only authorized to track shipments belonging to your account.</p>
        </div>
    @elseif($shipmentNumber !== '' && !$shipment)
        <div class="card-clean p-8 text-center">
            <h2 class="text-lg font-bold text-[#153E75]">Shipment Not Found</h2>
            <p class="text-sm text-[#64748B] mt-1">No record found for tracking number <span class="font-bold text-[#C62828]">{{ $shipmentNumber }}</span>.</p>
        </div>
    @elseif($shipment)
        @php $latest = $shipment->trackingEvents->last(); @endphp
        <div class="grid md:grid-cols-4 gap-4">
            <div class="card-clean p-5">
                <div class="text-xs text-[#64748B]">Shipment Number</div>
                <div class="text-lg font-extrabold text-[#153E75] mt-1">{{ $shipment->shipment_number }}</div>
                <div class="mt-2"><x-status-badge :status="$shipment->current_status" /></div>
            </div>
            <div class="card-clean p-5">
                <div class="text-xs text-[#64748B]">Origin → Destination</div>
                <div class="text-sm font-bold text-[#153E75] mt-1">{{ $shipment->origin->city }} → {{ $shipment->destination->city }}</div>
                <div class="text-xs text-[#64748B] mt-1">{{ $shipment->carrier->name }}</div>
            </div>
            <div class="card-clean p-5">
                <div class="text-xs text-[#64748B]">Current Location</div>
                <div class="text-sm font-bold text-[#153E75] mt-1">{{ $latest?->location_name ?? $shipment->origin->name }}</div>
                <div class="text-xs text-[#64748B] mt-1">{{ $latest?->event_time?->format('M d, Y H:i') }}</div>
            </div>
            <div class="card-clean p-5">
                <div class="text-xs text-[#64748B]">Estimated Arrival</div>
                <div class="text-sm font-bold text-[#153E75] mt-1">{{ $shipment->estimated_arrival?->format('M d, Y H:i') }}</div>
                @if($shipment->is_delayed)
                    <div class="text-xs font-bold text-[#C62828] mt-1">Delayed +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})</div>
                @else
                    <div class="text-xs font-semibold text-emerald-700 mt-1">On Schedule</div>
                @endif
            </div>
        </div>

        @if($shipment->vessel)
            @php $vFreshness = $shipment->vessel->freshnessStatus(); @endphp
            <div class="card-clean p-4 border-blue-200 bg-[#EAF2FB]/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs space-y-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-[#153E75]">Carrying Vessel: {{ $shipment->vessel->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $vFreshness === 'live' ? 'bg-emerald-100 text-emerald-800' : ($vFreshness === 'stale' ? 'bg-red-100 text-[#C62828]' : 'bg-amber-100 text-amber-800') }}">
                            {{ $vFreshness === 'live' ? 'Live AIS' : ($vFreshness === 'demonstration' ? 'Demo Reference' : ucfirst($vFreshness)) }}
                        </span>
                    </div>
                    <div class="text-[#64748B]">
                        MMSI {{ $shipment->vessel->mmsi }} · Pos: <span class="font-mono font-semibold text-slate-800">{{ number_format((float) $shipment->vessel->latitude, 4) }}, {{ number_format((float) $shipment->vessel->longitude, 4) }}</span>
                        · Speed: {{ $shipment->vessel->speed_knots !== null ? $shipment->vessel->speed_knots . ' kn' : 'N/A' }}
                        · Last AIS: {{ $shipment->vessel->last_ais_at?->format('M d, Y H:i') ?? 'N/A' }}
                    </div>
                </div>
                <a href="{{ route('map.vessels.show', $shipment->vessel) }}" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-semibold shrink-0 self-start sm:self-auto">
                    Inspect Vessel AIS
                </a>
            </div>
        @endif

        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 card-clean p-6">
                <h2 class="text-base font-bold text-[#153E75] mb-5">Tracking Timeline</h2>
                <div class="relative pl-6 border-l-2 border-[#153E75]/20 space-y-5">
                    @foreach($shipment->trackingEvents->sortByDesc('event_time') as $ev)
                        <div class="relative">
                            <span class="absolute -left-[31px] top-1 w-4 h-4 rounded-full border-2 border-white shadow {{ $ev->is_exception || $ev->status === 'DELAYED' ? 'bg-[#C62828]' : 'bg-[#153E75]' }}"></span>
                            <div class="flex items-center justify-between gap-2">
                                <x-status-badge :status="$ev->status" />
                                <span class="text-[11px] text-[#64748B]">{{ $ev->event_time?->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="text-sm font-semibold text-[#153E75] mt-1">{{ $ev->location_name }}</div>
                            <p class="text-xs text-[#64748B] mt-0.5">{{ $ev->description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-7 card-clean p-6">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-base font-bold text-[#153E75]">Route Visualization</h2>
                    <a href="{{ route('shipments.show', $shipment) }}" class="text-xs font-semibold text-[#C62828] hover:underline">Full Shipment Details →</a>
                </div>
                <div id="tracking-page-map" class="w-full h-[380px] rounded-xl border border-slate-200 z-0"></div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if($shipment)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const origin = [{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}];
    const dest = [{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}];
    const map = L.map('tracking-page-map').setView(origin, 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    @php
        $trackingWaypoints = $shipment->trackingEvents
            ->filter(fn($e) => $e->latitude !== null && $e->longitude !== null)
            ->values()
            ->map(fn($e) => [
                'lat' => (float) $e->latitude,
                'lng' => (float) $e->longitude,
                'status' => $e->status,
                'location' => $e->location_name,
                'time' => $e->event_time?->format('M d, Y H:i'),
                'is_exception' => (bool) $e->is_exception,
            ]);
    @endphp
    const waypoints = @json($trackingWaypoints);

    const points = [origin];
    waypoints.forEach(w => {
        points.push([w.lat, w.lng]);
        const fill = (w.is_exception || w.status === 'DELAYED') ? '#C62828' : '#153E75';
        L.circleMarker([w.lat, w.lng], { radius: 7, color: '#FFFFFF', weight: 2, fillColor: fill, fillOpacity: 0.95 })
            .addTo(map).bindPopup(`<strong>${w.status}</strong><br>${w.location}<br><small>${w.time}</small>`);
    });
    points.push(dest);

    L.circleMarker(origin, { radius: 9, color: '#FFFFFF', weight: 2, fillColor: '#153E75', fillOpacity: 1 })
        .addTo(map).bindPopup('<strong>Origin:</strong> {{ $shipment->origin->name }}');
    L.circleMarker(dest, { radius: 9, color: '#FFFFFF', weight: 2, fillColor: '#C62828', fillOpacity: 1 })
        .addTo(map).bindPopup('<strong>Destination:</strong> {{ $shipment->destination->name }}');

    const line = L.polyline(points, { color: '#153E75', weight: 3, dashArray: '6, 6' }).addTo(map);
    map.fitBounds(line.getBounds(), { padding: [40, 40] });
});
</script>
@endif
@endpush

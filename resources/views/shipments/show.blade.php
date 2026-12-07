@extends('layouts.app')

@section('title', $shipment->shipment_number . ' — SASKEH CARGO')
@section('page-title', 'Shipment ' . $shipment->shipment_number)
@section('page-subtitle', $shipment->origin->city . ' → ' . $shipment->destination->city . ' · ' . $shipment->carrier->name)

@section('content')
<div class="space-y-6">
    <!-- Top Summary & ETA Evaluation -->
    <div class="grid md:grid-cols-4 gap-4">
        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Current Status</div>
            <div class="mt-2 flex items-center gap-2">
                <x-status-badge :status="$shipment->current_status" />
            </div>
            <div class="text-xs text-[#64748B] mt-2">Customer: <span class="font-semibold text-[#153E75]">{{ $shipment->customer->name }}</span></div>
        </div>

        <div class="card-clean p-5">
            <div class="text-xs font-semibold text-[#64748B]">Cargo & Specifications</div>
            <div class="text-sm font-bold text-[#153E75] mt-1">{{ $shipment->cargo_type }}</div>
            <div class="text-xs text-[#64748B] mt-1">{{ $shipment->total_packages }} pkgs · {{ number_format($shipment->total_weight, 1) }} kg · {{ $shipment->total_volume }} m³</div>
        </div>

        <div class="card-clean p-5 {{ $shipment->is_delayed ? 'border-red-200 bg-red-50/40' : '' }}">
            <div class="text-xs font-semibold text-[#64748B]">ETA vs Expected Arrival</div>
            <div class="text-sm font-bold text-[#153E75] mt-1">ETA: {{ $shipment->estimated_arrival?->format('M d, Y H:i') }}</div>
            <div class="text-xs text-[#64748B]">Expected: {{ $shipment->expected_arrival?->format('M d, Y H:i') }}</div>
            @if($shipment->is_delayed)
                <div class="text-xs font-bold text-[#C62828] mt-1">Delayed +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})</div>
                @if($shipment->delay_reason)
                    <div class="text-[11px] text-slate-700 mt-0.5">{{ $shipment->delay_reason }}</div>
                @endif
            @else
                <div class="text-xs font-semibold text-emerald-700 mt-1">On Schedule</div>
            @endif
            <div class="text-[10px] text-[#64748B] mt-1.5 pt-1.5 border-t border-slate-200/70">
                Rules: Threshold {{ $delayRules['threshold_hours'] }}h · LOW &le;{{ $delayRules['low_max_hours'] }}h · MED &le;{{ $delayRules['medium_max_hours'] }}h · HIGH &gt;{{ $delayRules['medium_max_hours'] }}h
            </div>
        </div>

        <div class="card-clean p-5 bg-[#EAF2FB]/60 border-blue-200">
            <div class="text-xs font-semibold text-[#153E75]">Route Weather Telemetry</div>
            @if($weather && $weather['status'] === 'ok')
                <div class="text-xl font-extrabold text-[#153E75] mt-1">{{ $weather['temperature'] }}°C</div>
                <div class="text-xs text-slate-700">{{ $weather['condition'] }} · Wind {{ $weather['wind_speed'] }} km/h</div>
                <div class="text-[10px] text-[#64748B] mt-1">Source: {{ $weather['source'] }}</div>
            @else
                <div class="text-sm font-bold text-[#153E75] mt-1">Telemetry Offline</div>
                <div class="text-xs text-[#64748B] mt-1">{{ $weather['error'] ?? 'Weather API unavailable.' }}</div>
            @endif
        </div>
    </div>

    @if($shipment->vessel)
        @php $vFreshness = $shipment->vessel->freshnessStatus(); @endphp
        <div class="card-clean p-4 border-blue-200 bg-[#EAF2FB]/40 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#153E75] text-white flex items-center justify-center shrink-0">
                    <i data-lucide="ship" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-[#153E75]">Carrying Vessel: {{ $shipment->vessel->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $vFreshness === 'live' ? 'bg-emerald-100 text-emerald-800' : ($vFreshness === 'stale' ? 'bg-red-100 text-[#C62828]' : 'bg-amber-100 text-amber-800') }}">
                            {{ $vFreshness === 'live' ? 'Live AIS' : ($vFreshness === 'demonstration' ? 'Demo Reference' : ucfirst($vFreshness)) }}
                        </span>
                    </div>
                    <div class="text-xs text-[#64748B] mt-0.5">
                        MMSI: <strong class="text-slate-800">{{ $shipment->vessel->mmsi }}</strong>
                        @if($shipment->vessel->imo) · IMO: <strong class="text-slate-800">{{ $shipment->vessel->imo }}</strong> @endif
                        · AIS Position: <strong class="font-mono text-slate-800">{{ number_format((float) $shipment->vessel->latitude, 4) }}, {{ number_format((float) $shipment->vessel->longitude, 4) }}</strong>
                        · Speed: <strong class="text-slate-800">{{ $shipment->vessel->speed_knots !== null ? $shipment->vessel->speed_knots . ' kn' : 'N/A' }}</strong>
                        · Last AIS: <strong class="text-slate-800">{{ $shipment->vessel->last_ais_at?->format('M d, Y H:i') ?? 'N/A' }}</strong>
                    </div>
                </div>
            </div>
            <a href="{{ route('map.vessels.show', $shipment->vessel) }}" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-semibold shrink-0 self-start md:self-auto">
                View Vessel AIS Details
            </a>
        </div>
    @endif

    <!-- Map + Timeline -->
    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Chronological Timeline -->
        <div class="lg:col-span-5 card-clean p-6 space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#153E75]">Chronological Tracking Timeline</h2>
                <span class="text-xs text-[#64748B]">{{ $shipment->trackingEvents->count() }} events</span>
            </div>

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

        <!-- Leaflet Map -->
        <div class="lg:col-span-7 card-clean p-6">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-base font-bold text-[#153E75]">Shipment Route Map</h2>
                    <p class="text-xs text-[#64748B]">Blue: Origin & Transit Points · Red: Destination & Exceptions</p>
                </div>
                @can('update', $shipment)
                    @if(!$shipment->isTerminal())
                        <a href="{{ route('shipments.edit', $shipment) }}" class="btn-secondary px-3 py-1.5 rounded-lg text-xs font-semibold">Edit Shipment</a>
                    @endif
                @endcan
            </div>
            <div id="shipment-detail-map" class="w-full h-[380px] rounded-xl border border-slate-200 z-0"></div>
        </div>
    </div>

    <!-- Operator Controls: Add Tracking Event & Log Exception -->
    @if(auth()->user()->isOperator() && !$shipment->isTerminal())
        <div class="grid lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 card-clean p-6">
                <h2 class="text-base font-bold text-[#153E75] mb-1">Append Tracking Event</h2>
                <p class="text-xs text-[#64748B] mb-4">Historical events are preserved; status transitions are strictly validated.</p>
                <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="grid sm:grid-cols-2 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[#153E75] mb-1">Next Status *</label>
                        <select name="status" required class="w-full px-3 py-2 rounded-xl bg-[#EAF2FB] border border-blue-200 text-sm font-semibold text-[#153E75]">
                            @foreach($allowedNextStatuses as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#153E75] mb-1">Segment Transport Mode</label>
                        <select name="transport_mode" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm font-semibold text-[#153E75]">
                            <option value="">Auto (Follow Shipment)</option>
                            <option value="SEA">SEA (Cargo Ship)</option>
                            <option value="LAND">LAND (Cargo Truck)</option>
                            <option value="AIR">AIR (Cargo Plane)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-[#153E75] mb-1">Preset Hub (Optional)</label>
                        <select id="preset-loc" name="location_id" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                            <option value="">Custom waypoint...</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" data-name="{{ $loc->name }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">
                                    {{ $loc->city }} ({{ $loc->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#153E75] mb-1">Location Name *</label>
                        <input id="track-loc-name" type="text" name="location_name" required placeholder="e.g. Port of Singapore"
                               class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-[#153E75] mb-1">Latitude</label>
                            <input id="track-lat" type="number" step="0.000001" name="latitude" placeholder="1.2644"
                                   class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#153E75] mb-1">Longitude</label>
                            <input id="track-lng" type="number" step="0.000001" name="longitude" placeholder="103.8402"
                                   class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-[#153E75] mb-1">Description *</label>
                        <input type="text" name="description" required placeholder="Milestone description (e.g. Vessel departed port on schedule)"
                               class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="btn-primary px-5 py-2 rounded-xl text-xs font-semibold">Record Tracking Event</button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-5 card-clean p-6">
                <h2 class="text-base font-bold text-[#C62828] mb-1">Log Shipment Exception</h2>
                <p class="text-xs text-[#64748B] mb-4">Report operational disruptions or holds.</p>
                <form method="POST" action="{{ route('exceptions.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="shipment_id" value="{{ $shipment->id }}">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-[#153E75] mb-1">Exception Type</label>
                            <select name="exception_type" required class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold">
                                @foreach($exceptionTypes as $type)
                                    <option value="{{ $type }}">{{ str_replace('_', ' ', $type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#153E75] mb-1">Severity</label>
                            <select name="severity" required class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold">
                                <option value="LOW">LOW</option>
                                <option value="MEDIUM" selected>MEDIUM</option>
                                <option value="HIGH">HIGH</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#153E75] mb-1">Notes / Description *</label>
                        <textarea name="notes" rows="3" required placeholder="Describe exception details..."
                                  class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary px-5 py-2 rounded-xl text-xs font-semibold">Log Exception</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Cargo Items & Exceptions History -->
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="card-clean p-6">
            <h2 class="text-base font-bold text-[#153E75] mb-3">Cargo Consignment Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-[#64748B] border-b border-slate-100">
                            <th class="pb-2">Item</th>
                            <th class="pb-2">Qty</th>
                            <th class="pb-2">Weight</th>
                            <th class="pb-2 text-right">Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($shipment->items as $item)
                            <tr>
                                <td class="py-2.5 font-semibold text-[#153E75]">{{ $item->item_name }}</td>
                                <td class="py-2.5">{{ $item->quantity }} {{ $item->unit }}</td>
                                <td class="py-2.5">{{ number_format($item->weight, 1) }} kg</td>
                                <td class="py-2.5 text-right">${{ number_format($item->declared_value, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-clean p-6">
            <h2 class="text-base font-bold text-[#153E75] mb-3">Recorded Exceptions</h2>
            <div class="space-y-3">
                @forelse($shipment->exceptions as $ex)
                    <div class="p-3.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#153E75]">{{ str_replace('_', ' ', $ex->exception_type) }}</span>
                            <div class="flex items-center gap-1.5">
                                <x-status-badge :status="$ex->severity" />
                                <x-status-badge :status="$ex->status" />
                            </div>
                        </div>
                        <p class="text-xs text-[#64748B] mt-1">{{ $ex->notes }}</p>
                        <div class="text-[11px] text-[#64748B] mt-1">
                            Detected: {{ $ex->detected_at?->format('M d, Y H:i') }}
                            @if($ex->resolved_at)
                                · Resolved: {{ $ex->resolved_at->format('M d, Y H:i') }}
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B]">No exceptions logged for this shipment.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const presetSelect = document.getElementById('preset-loc');
    if (presetSelect) {
        presetSelect.addEventListener('change', (e) => {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.dataset.name) {
                document.getElementById('track-loc-name').value = opt.dataset.name;
                document.getElementById('track-lat').value = opt.dataset.lat;
                document.getElementById('track-lng').value = opt.dataset.lng;
            }
        });
    }

    const origin = [{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}];
    const dest = [{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}];
    const map = L.map('shipment-detail-map').setView(origin, 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    @php
        $mapWaypoints = $shipment->trackingEvents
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
    const waypoints = @json($mapWaypoints);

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
@endpush

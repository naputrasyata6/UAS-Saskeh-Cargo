@extends('layouts.app')

@section('title', $vessel->name . ' — Vessel AIS Details — SASKEH CARGO')
@section('page-title', $vessel->name)
@section('page-subtitle', 'MMSI ' . $vessel->mmsi . ($vessel->imo ? ' · IMO ' . $vessel->imo : '') . ' · ' . ($vessel->vessel_type ?? 'Cargo Ship'))

@section('content')
@php
    $freshness = $vesselData['freshness'];
    $badgeClass = match ($freshness) {
        'live' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'stale' => 'bg-red-100 text-[#C62828] border-red-200',
        'demonstration' => 'bg-amber-100 text-amber-800 border-amber-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<div class="space-y-6">
    <!-- Top Header & Data Classification Notice -->
    <div class="card-clean p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-extrabold text-[#153E75]">{{ $vessel->name }}</h2>
                <span class="px-2.5 py-0.5 rounded-full border text-xs font-bold uppercase {{ $badgeClass }}">
                    {{ $freshness === 'live' ? 'Live AIS' : ($freshness === 'demonstration' ? 'Demo Reference' : ucfirst($freshness)) }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#EAF2FB] text-[#153E75] text-xs font-bold">
                    {{ $vesselData['movement_state'] }}
                </span>
            </div>
            <p class="text-xs text-[#64748B]">
                Source: <strong class="text-slate-700">{{ strtoupper($vessel->ais_provider ?? $vessel->data_source) }}</strong>
                · Last AIS Update: <strong class="text-slate-700">{{ $vesselData['last_ais_at'] ?? 'N/A' }}</strong> ({{ $vesselData['last_ais_human'] }})
            </p>
        </div>

        <a href="{{ route('map.index') }}" class="btn-secondary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 self-start sm:self-auto">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Back to Cargo Map</span>
        </a>
    </div>

    @if($freshness === 'stale')
        <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-xs text-[#C62828] font-medium">
            Warning: This vessel has not transmitted a recent AIS position within the freshness window. Coordinates reflect its last known reported position.
        </div>
    @elseif($freshness === 'demonstration')
        <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-medium">
            Demonstration Reference Vessel: Displayed for maritime corridor visualization and shipment integration preview. Configure an AIS API key in <code>.env</code> and run <code>php artisan ais:sync</code> for live AIS traffic.
        </div>
    @endif

    <!-- Full Telemetry Specs -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="card-clean p-4">
            <div class="text-xs text-[#64748B]">MMSI / IMO</div>
            <div class="text-sm font-extrabold text-[#153E75] mt-1">{{ $vessel->mmsi }}</div>
            <div class="text-xs text-[#64748B] mt-0.5">IMO: {{ $vessel->imo ?? 'Not reported' }} · Callsign: {{ $vessel->callsign ?? 'N/A' }}</div>
        </div>
        <div class="card-clean p-4">
            <div class="text-xs text-[#64748B]">Type & Flag</div>
            <div class="text-sm font-extrabold text-[#153E75] mt-1">{{ $vessel->vessel_type }}</div>
            <div class="text-xs text-[#64748B] mt-0.5">Flag: {{ $vessel->flag_country ?? 'Unknown' }}</div>
        </div>
        <div class="card-clean p-4">
            <div class="text-xs text-[#64748B]">Position & Region</div>
            <div class="text-sm font-mono font-bold text-[#153E75] mt-1">{{ number_format((float) $vessel->latitude, 5) }}, {{ number_format((float) $vessel->longitude, 5) }}</div>
            <div class="text-xs text-[#64748B] mt-0.5">{{ $vessel->region ?? 'Global High Seas' }}</div>
        </div>
        <div class="card-clean p-4">
            <div class="text-xs text-[#64748B]">Speed & Course</div>
            <div class="text-sm font-extrabold text-[#153E75] mt-1">
                {{ $vessel->speed_knots !== null ? $vessel->speed_knots . ' kn' : 'N/A' }} · {{ $vessel->course !== null ? $vessel->course . '°' : 'N/A' }}
            </div>
            <div class="text-xs text-[#64748B] mt-0.5">Heading: {{ $vessel->heading !== null ? $vessel->heading . '°' : 'N/A' }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Map & Track -->
        <div class="lg:col-span-7 card-clean p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-[#153E75]">Live Position & Historical Track</h3>
                <span class="text-xs text-[#64748B]">{{ $positions->count() }} recorded points</span>
            </div>
            <div id="vessel-detail-map" class="w-full h-[380px] rounded-xl border border-slate-200 z-0"></div>
        </div>

        <!-- Voyage & Dimensions -->
        <div class="lg:col-span-5 card-clean p-5 space-y-4">
            <h3 class="text-base font-bold text-[#153E75]">Voyage & Particulars</h3>
            <dl class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-[#F5F7FA]">
                    <dt class="text-[#64748B]">Origin / Last Port</dt>
                    <dd class="font-bold text-[#153E75] mt-0.5">{{ $vessel->origin_port ?? 'Unavailable' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-[#F5F7FA]">
                    <dt class="text-[#64748B]">Destination Port</dt>
                    <dd class="font-bold text-[#153E75] mt-0.5">{{ $vessel->destination_port ?? 'Not reported' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-[#F5F7FA]">
                    <dt class="text-[#64748B]">AIS ETA</dt>
                    <dd class="font-bold text-[#153E75] mt-0.5">{{ $vessel->eta?->format('M d, Y H:i') ?? 'Not reported' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-[#F5F7FA]">
                    <dt class="text-[#64748B]">Navigational Status</dt>
                    <dd class="font-bold text-[#153E75] mt-0.5">{{ $vessel->nav_status ?? 'Unknown' }}</dd>
                </div>
                <div class="p-3 rounded-xl bg-[#F5F7FA]">
                    <dt class="text-[#64748B]">Dimensions (L × W)</dt>
                    <dd class="font-bold text-[#153E75] mt-0.5">
                        {{ ($vessel->length && $vessel->width) ? "{$vessel->length}m × {$vessel->width}m" : 'N/A' }}
                    </dd>
                </div>
                <div class="p-3 rounded-xl bg-[#F5F7FA]">
                    <dt class="text-[#64748B]">Draught</dt>
                    <dd class="font-bold text-[#153E75] mt-0.5">{{ $vessel->draught !== null ? $vessel->draught . ' m' : 'N/A' }}</dd>
                </div>
            </dl>

            <div class="pt-2 border-t border-slate-100">
                <h4 class="text-xs font-bold text-[#153E75] mb-2">Linked SASKEH CARGO Shipments ({{ $shipments->count() }})</h4>
                @forelse($shipments as $s)
                    <a href="{{ route('shipments.show', $s) }}" class="block p-3 mb-2 rounded-xl border border-slate-200 hover:border-[#153E75] hover:bg-[#EAF2FB]/40 transition">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-[#153E75]">{{ $s->shipment_number }}</span>
                            <x-status-badge :status="$s->current_status" />
                        </div>
                        <div class="text-xs text-slate-700 mt-1">{{ $s->origin->city }} → {{ $s->destination->city }}</div>
                        <div class="text-[11px] text-[#64748B] mt-0.5">Carrier: {{ $s->carrier->name }} · ETA: {{ $s->estimated_arrival?->format('M d, Y H:i') }}</div>
                    </a>
                @empty
                    <p class="text-xs text-[#64748B]">No SASKEH CARGO shipments are linked to this vessel.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- AIS Position History Table -->
    <div class="card-clean p-5">
        <h3 class="text-base font-bold text-[#153E75] mb-3">AIS Position History</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-left text-[#64748B] border-b border-slate-200">
                        <th class="pb-2 font-semibold">Timestamp</th>
                        <th class="pb-2 font-semibold">Coordinates</th>
                        <th class="pb-2 font-semibold">Speed</th>
                        <th class="pb-2 font-semibold">Course</th>
                        <th class="pb-2 font-semibold">Nav Status</th>
                        <th class="pb-2 font-semibold">Source</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($positions as $pos)
                        <tr>
                            <td class="py-2.5 font-semibold text-[#153E75]">{{ $pos->recorded_at?->format('M d, Y H:i:s') }}</td>
                            <td class="py-2.5 font-mono text-slate-700">{{ number_format($pos->latitude, 5) }}, {{ number_format($pos->longitude, 5) }}</td>
                            <td class="py-2.5">{{ $pos->speed_knots !== null ? $pos->speed_knots . ' kn' : 'N/A' }}</td>
                            <td class="py-2.5">{{ $pos->course !== null ? $pos->course . '°' : 'N/A' }}</td>
                            <td class="py-2.5">{{ $pos->nav_status ?? 'N/A' }}</td>
                            <td class="py-2.5 uppercase text-[10px] font-bold text-[#64748B]">{{ $pos->data_source }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-[#64748B]">No historical AIS breadcrumbs recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pos = [{{ (float) $vessel->latitude }}, {{ (float) $vessel->longitude }}];
    const track = @json($vesselData['track']);
    const heading = {{ (float) ($vessel->course ?? $vessel->heading ?? 0) }};

    const map = L.map('vessel-detail-map').setView(pos, 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    if (track.length > 1) {
        const pts = track.map(p => [p.lat, p.lng]);
        pts.forEach(pt => {
            L.circleMarker(pt, { radius: 4, color: '#FFFFFF', weight: 1.5, fillColor: '#153E75', fillOpacity: 0.8 }).addTo(map);
        });
        const poly = L.polyline(pts, { color: '#153E75', weight: 2.5, dashArray: '5, 5' }).addTo(map);
        map.fitBounds(poly.getBounds(), { padding: [40, 40], maxZoom: 7 });
    }

    const shipIcon = L.divIcon({
        className: 'saskeh-vessel-icon',
        html: `<div style="width:32px;height:32px;transform:rotate(${heading}deg);">
                <svg viewBox="0 0 24 24" width="32" height="32" fill="none">
                    <path d="M12 2L17.5 14.5L15 21H9L6.5 14.5L12 2Z" fill="#C62828" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
                    <circle cx="12" cy="11" r="1.7" fill="#FFFFFF"/>
                </svg>
               </div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    });

    L.marker(pos, { icon: shipIcon }).addTo(map)
        .bindPopup('<strong>{{ addslashes($vessel->name) }}</strong><br>MMSI: {{ $vessel->mmsi }}')
        .openPopup();
});
</script>
@endpush

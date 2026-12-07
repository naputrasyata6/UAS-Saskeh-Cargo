<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Shipment — SASKEH CARGO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}" />
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FA; color: #1E293B; }
        h1, h2, h3, h4, .font-display { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

<header class="bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <a href="{{ route('landing') }}"><x-brand-logo theme="light" /></a>
        <div class="flex items-center gap-3">
            <a href="{{ route('landing') }}" class="text-sm font-medium text-[#153E75] hover:text-[#C62828]">Home</a>
            @auth
                <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="px-4 py-2 rounded-xl bg-[#C62828] text-white text-sm font-semibold">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-[#153E75] text-white text-sm font-semibold">Login</a>
            @endauth
        </div>
    </div>
</header>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Search Header -->
    <div class="bg-[#153E75] text-white rounded-2xl p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-bold">Public Shipment Tracking</h1>
        <p class="text-sm text-blue-100 mt-1">Enter your SASKEH CARGO tracking number to view live milestones, ETA status, and route map.</p>
        <form action="{{ route('public.track') }}" method="GET" class="mt-5 flex flex-col sm:flex-row gap-3">
            <input type="text" name="shipment_number" value="{{ $shipmentNumber }}" placeholder="e.g. SKH-2026-1001" required
                   class="flex-1 px-4 py-3 rounded-xl bg-white text-slate-800 text-sm font-semibold focus:outline-none">
            <button type="submit" class="px-6 py-3 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white font-semibold text-sm inline-flex items-center justify-center gap-2 transition">
                <i data-lucide="search" class="w-4 h-4"></i>
                <span>Track Now</span>
            </button>
        </form>
        @if($sampleNumbers->isNotEmpty())
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-blue-100">
                <span>Samples:</span>
                @foreach($sampleNumbers as $num)
                    <a href="{{ route('public.track', ['shipment_number' => $num]) }}" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white font-semibold">{{ $num }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if($searched && !$shipment)
        <div class="bg-white rounded-2xl p-8 border border-red-200 text-center">
            <div class="w-12 h-12 rounded-full bg-red-50 text-[#C62828] flex items-center justify-center mx-auto mb-3">
                <i data-lucide="package-x" class="w-6 h-6"></i>
            </div>
            <h2 class="text-lg font-bold text-[#153E75]">Shipment Not Found</h2>
            <p class="text-sm text-[#64748B] mt-1">No shipment matched tracking number <span class="font-semibold text-[#C62828]">{{ $shipmentNumber }}</span>.</p>
        </div>
    @elseif($shipment)
        @php
            $latest = $shipment->trackingEvents->last();
        @endphp
        <!-- Summary Cards -->
        <div class="grid md:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <div class="text-xs font-medium text-[#64748B]">Tracking Number</div>
                <div class="text-lg font-extrabold text-[#153E75] mt-1">{{ $shipment->shipment_number }}</div>
                <div class="mt-2"><x-status-badge :status="$shipment->current_status" /></div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <div class="text-xs font-medium text-[#64748B]">Origin → Destination</div>
                <div class="text-sm font-bold text-[#153E75] mt-1">{{ $shipment->origin->city }} → {{ $shipment->destination->city }}</div>
                <div class="text-xs text-[#64748B] mt-1">{{ $shipment->carrier->name }} ({{ $shipment->transport_mode }})</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <div class="text-xs font-medium text-[#64748B]">Estimated Arrival (ETA)</div>
                <div class="text-sm font-bold text-[#153E75] mt-1">{{ $shipment->estimated_arrival?->format('M d, Y H:i') }}</div>
                @if($shipment->is_delayed)
                    <div class="text-xs font-semibold text-[#C62828] mt-1">Delayed +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})</div>
                @else
                    <div class="text-xs font-semibold text-emerald-600 mt-1">On Schedule</div>
                @endif
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <div class="text-xs font-medium text-[#64748B]">Current Location & Weather</div>
                <div class="text-sm font-bold text-[#153E75] mt-1 truncate">{{ $latest?->location_name ?? $shipment->origin->name }}</div>
                @if($weather && $weather['status'] === 'ok')
                    <div class="text-xs text-[#64748B] mt-1">{{ $weather['temperature'] }}°C · {{ $weather['condition'] }} ({{ $weather['source'] }})</div>
                @else
                    <div class="text-xs text-[#64748B] mt-1">Weather feed offline / unavailable</div>
                @endif
            </div>
        </div>

        @if($shipment->vessel)
            @php $vFreshness = $shipment->vessel->freshnessStatus(); @endphp
            <div class="bg-white rounded-2xl p-4 border border-blue-200 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-[#153E75]">Assigned Carrying Vessel: {{ $shipment->vessel->name }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $vFreshness === 'live' ? 'bg-emerald-100 text-emerald-800' : ($vFreshness === 'stale' ? 'bg-red-100 text-[#C62828]' : 'bg-amber-100 text-amber-800') }}">
                            {{ $vFreshness === 'live' ? 'Live AIS' : ($vFreshness === 'demonstration' ? 'Demo Reference' : ucfirst($vFreshness)) }}
                        </span>
                    </div>
                    <div class="text-[#64748B] mt-0.5">
                        MMSI: {{ $shipment->vessel->mmsi }} @if($shipment->vessel->imo)· IMO: {{ $shipment->vessel->imo }}@endif
                        · AIS Position: {{ number_format((float) $shipment->vessel->latitude, 4) }}, {{ number_format((float) $shipment->vessel->longitude, 4) }}
                        · Last AIS: {{ $shipment->vessel->last_ais_at?->format('M d, Y H:i') ?? 'N/A' }}
                    </div>
                </div>
            </div>
        @endif

        <div class="grid lg:grid-cols-12 gap-6">
            <!-- Timeline -->
            <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <h2 class="text-lg font-bold text-[#153E75] mb-5">Chronological Tracking Timeline</h2>
                <div class="relative pl-6 border-l-2 border-[#153E75]/20 space-y-6">
                    @foreach($shipment->trackingEvents->sortByDesc('event_time') as $ev)
                        <div class="relative">
                            <span class="absolute -left-[31px] top-1 w-4 h-4 rounded-full border-2 border-white shadow {{ $ev->is_exception || $ev->status === 'DELAYED' ? 'bg-[#C62828]' : 'bg-[#153E75]' }}"></span>
                            <div class="flex items-center justify-between gap-2">
                                <x-status-badge :status="$ev->status" />
                                <span class="text-xs text-[#64748B]">{{ $ev->event_time?->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="text-sm font-semibold text-[#153E75] mt-1.5">{{ $ev->location_name }}</div>
                            <p class="text-xs text-[#64748B] mt-0.5">{{ $ev->description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Leaflet Map -->
            <div class="lg:col-span-7 bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-[#153E75]">Live Route Telemetry Map</h2>
                    <span class="text-xs text-[#64748B]">Blue: Origin/Transit · Red: Destination/Alert</span>
                </div>
                <div id="public-track-map" class="w-full h-[380px] rounded-xl border border-slate-200 z-0"></div>
            </div>
        </div>
    @endif
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
        @if($shipment)
            const map = L.map('public-track-map').setView([{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}], 4);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const origin = [{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}];
            const dest = [{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}];
            @php
                $publicWaypoints = $shipment->trackingEvents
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
            const waypoints = @json($publicWaypoints);

            const pts = [origin];
            waypoints.forEach(w => {
                pts.push([w.lat, w.lng]);
                const color = (w.is_exception || w.status === 'DELAYED') ? '#C62828' : '#153E75';
                L.circleMarker([w.lat, w.lng], { radius: 7, color: '#FFFFFF', weight: 2, fillColor: color, fillOpacity: 0.95 })
                    .addTo(map)
                    .bindPopup(`<strong>${w.status}</strong><br>${w.location}<br><small>${w.time}</small>`);
            });
            pts.push(dest);

            L.circleMarker(origin, { radius: 9, color: '#FFFFFF', weight: 2, fillColor: '#153E75', fillOpacity: 1 })
                .addTo(map).bindPopup('<strong>Origin:</strong> {{ $shipment->origin->name }}');
            L.circleMarker(dest, { radius: 9, color: '#FFFFFF', weight: 2, fillColor: '#C62828', fillOpacity: 1 })
                .addTo(map).bindPopup('<strong>Destination:</strong> {{ $shipment->destination->name }}');

            const line = L.polyline(pts, { color: '#153E75', weight: 3, dashArray: '6, 6' }).addTo(map);
            map.fitBounds(line.getBounds(), { padding: [40, 40] });
        @endif
    });
</script>
</body>
</html>

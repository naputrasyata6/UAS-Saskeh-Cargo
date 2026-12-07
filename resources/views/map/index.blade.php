@extends('layouts.app')

@section('title', 'Global Cargo & AIS Vessel Map — SASKEH CARGO')
@section('page-title', 'Real-World Cargo Vessel Tracking')
@section('page-subtitle', 'Interactive OpenStreetMap maritime visibility powered by AIS telemetry and SASKEH CARGO shipments')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet-markercluster/MarkerCluster.css') }}" />
<link rel="stylesheet" href="{{ asset('vendor/leaflet-markercluster/MarkerCluster.Default.css') }}" />
<style>
    .saskeh-vessel-icon { background: transparent; border: none; }
    .saskeh-port-icon { background: transparent; border: none; }
    .saskeh-port-cluster { background: transparent; border: none; }
    .saskeh-port-cluster-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9999px;
        background: #153E75;
        color: #FFFFFF;
        border: 2.5px solid #FFFFFF;
        box-shadow: 0 3px 10px rgba(21, 62, 117, 0.35);
        font-family: 'Inter', sans-serif;
        font-weight: 800;
        font-size: 11px;
    }
    .saskeh-port-cluster-badge.cluster-lg {
        background: #C62828;
        box-shadow: 0 3px 12px rgba(198, 40, 40, 0.4);
    }
    .leaflet-popup-content-wrapper { border-radius: 14px; box-shadow: 0 10px 25px rgba(21, 62, 117, 0.15); }
    .leaflet-popup-content { margin: 12px 14px; font-family: 'Inter', sans-serif; }
</style>
@endpush

@section('content')
@php
    $stats = $vesselsData['stats'];
    $initialVessels = $vesselsData['vessels'];
@endphp

<div class="space-y-5">
    <!-- Cargo Map Dashboard Statistics -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#64748B]">Vessels Available</span>
                <span class="w-7 h-7 rounded-lg bg-[#EAF2FB] text-[#153E75] flex items-center justify-center">
                    <i data-lucide="ship" class="w-4 h-4"></i>
                </span>
            </div>
            <div id="stat-total-available" class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $stats['total_available'] }}</div>
            <div id="stat-source-breakdown" class="text-[11px] text-[#64748B] mt-1">
                Live: {{ $stats['live_ais_count'] }} · Hist: {{ $stats['historical_count'] }} · Demo: {{ $stats['demonstration_count'] }}
            </div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#64748B]">Live Sailing (AIS)</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                </span>
            </div>
            <div id="stat-underway" class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $stats['underway_count'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1">Fresh AIS signal (&le; {{ $stats['stale_threshold_minutes'] }}m)</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#64748B]">In Port / Moored</span>
                <span class="w-7 h-7 rounded-lg bg-[#EAF2FB] text-[#153E75] flex items-center justify-center">
                    <i data-lucide="anchor" class="w-4 h-4"></i>
                </span>
            </div>
            <div id="stat-in-port" class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $stats['in_port_count'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1"><span id="stat-total-ports">{{ $ports->count() }}</span> international ports mapped</div>
        </div>

        <div class="card-clean p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-[#64748B]">Stale / No Update</span>
                <span class="w-7 h-7 rounded-lg bg-red-50 text-[#C62828] flex items-center justify-center">
                    <i data-lucide="clock-alert" class="w-4 h-4"></i>
                </span>
            </div>
            <div id="stat-stale" class="text-2xl font-extrabold text-[#C62828] mt-1">{{ $stats['stale_count'] }}</div>
            <div class="text-[11px] text-[#64748B] mt-1">No AIS report &gt; {{ $stats['stale_threshold_minutes'] }}m</div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card-clean p-4">
        <form id="vessel-filter-form" onsubmit="event.preventDefault(); applyVesselFilters();" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Search Vessel (Name, MMSI, IMO, Destination)</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3 top-2.5"></i>
                    <input id="filter-search" type="text" value="{{ $filters['search'] ?? '' }}"
                           placeholder="e.g. SENTOSA, 563014200, 9778791, Rotterdam..."
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:border-[#153E75]">
                </div>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Vessel Type</label>
                <select id="filter-type" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    <option value="all">All Cargo Types</option>
                    @foreach($vesselTypes as $type)
                        <option value="{{ $type }}" @selected(($filters['vessel_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Maritime Region</label>
                <select id="filter-region" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    <option value="all">All Regions</option>
                    @foreach($regions as $reg)
                        <option value="{{ $reg }}" @selected(($filters['region'] ?? '') === $reg)>{{ $reg }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Data Source / Freshness</label>
                <select id="filter-source" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    <option value="all">All Records</option>
                    <option value="live_ais">Live AIS (Fresh)</option>
                    <option value="stale">Stale Signal</option>
                    <option value="historical">Historical</option>
                    <option value="demonstration">Demonstration</option>
                </select>
            </div>

            <div class="lg:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 btn-primary px-3 py-2 rounded-xl text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>Apply</span>
                </button>
                <button type="button" onclick="clearVesselFilters()" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Reset
                </button>
            </div>
        </form>

        <!-- Map Layer Toggles & Color Legend -->
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-4">
                <span class="inline-flex items-center gap-1.5 text-slate-700">
                    <span class="w-3 h-3 rounded-full bg-[#153E75]"></span> Cargo / Container Vessel
                </span>
                <span class="inline-flex items-center gap-1.5 text-slate-700">
                    <span class="w-3 h-3 rounded-full bg-[#C62828]"></span> Tanker / Alert / Delayed Shipment
                </span>
                <span class="inline-flex items-center gap-1.5 text-slate-700">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span> Demo / Stale / Historical
                </span>
                <span class="inline-flex items-center gap-1.5 text-slate-700">
                    <span class="w-3.5 h-3.5 rounded-full bg-[#153E75] border-2 border-white ring-1 ring-[#C62828]"></span> International Port (Clustered)
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs">
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-[#153E75]">
                    <input type="checkbox" id="toggle-ports" checked onchange="toggleMapLayers()" class="rounded text-[#153E75]">
                    Ports ({{ $ports->count() }})
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-[#153E75]">
                    <input type="checkbox" id="toggle-tracks" checked onchange="toggleMapLayers()" class="rounded text-[#153E75]">
                    Vessel Tracks
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-[#153E75]">
                    <input type="checkbox" id="toggle-shipments" checked onchange="toggleMapLayers()" class="rounded text-[#153E75]">
                    Shipment Routes
                </label>
            </div>
        </div>
    </div>

    <!-- International Ports Filter & Regional Distribution Bar -->
    <div class="card-clean p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-[#153E75] text-white flex items-center justify-center">
                    <i data-lucide="anchor" class="w-4 h-4"></i>
                </span>
                <div>
                    <h2 class="text-xs font-bold text-[#153E75]">International Ports Network ({{ $ports->count() }} World Ports)</h2>
                    <p class="text-[11px] text-[#64748B]">Filter clustered sea ports by continent, country, port name, or UN/LOCODE</p>
                </div>
            </div>
            <span id="visible-port-pill" class="px-2.5 py-1 rounded-full bg-[#EAF2FB] text-[#153E75] text-[11px] font-bold">
                {{ $ports->count() }} ports shown
            </span>
        </div>

        <!-- Clickable Continent / Region Pills with Exact Database Totals -->
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" onclick="quickFilterPortRegion('all')" data-port-region-pill="all"
                    class="port-region-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#153E75] text-white transition">
                All Regions ({{ $ports->count() }})
            </button>
            @foreach($portStatsByRegion as $pReg => $pCount)
                <button type="button" onclick="quickFilterPortRegion(@js($pReg))" data-port-region-pill="{{ $pReg }}"
                        class="port-region-pill px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#F5F7FA] border border-slate-200 text-[#153E75] hover:border-[#153E75] transition">
                    {{ $pReg }} ({{ $pCount }})
                </button>
            @endforeach
        </div>

        <form id="port-filter-form" onsubmit="event.preventDefault(); applyPortFilters();" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-5">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Search Port (Name, UN/LOCODE, City, Country)</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3 top-2.5"></i>
                    <input id="port-filter-search" type="text" placeholder="e.g. Tanjung Priok, SGSIN, Rotterdam, Durban..."
                           oninput="applyPortFilters()"
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:border-[#153E75]">
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Continent / Region</label>
                <select id="port-filter-region" onchange="onPortRegionChange()" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    <option value="all">All Continents ({{ $ports->count() }})</option>
                    @foreach($portStatsByRegion as $pReg => $pCount)
                        <option value="{{ $pReg }}">{{ $pReg }} ({{ $pCount }})</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-[#153E75] mb-1">Country</label>
                <select id="port-filter-country" onchange="applyPortFilters()" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    <option value="all">All Countries</option>
                    @foreach($portCountries as $country)
                        <option value="{{ $country }}">{{ $country }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 btn-secondary px-3 py-2 rounded-xl text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="anchor" class="w-3.5 h-3.5"></i>
                    <span>Find Port</span>
                </button>
                <button type="button" onclick="clearPortFilters()" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Reset
                </button>
            </div>
        </form>
    </div>

    <!-- Cargo Shipment Simulation Studio -->
    <div id="simulation-studio" class="card-clean p-4 sm:p-5 border-[#153E75]/25 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#C62828] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="play-circle" class="w-5 h-5"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-[#153E75]">Cargo Shipment Simulation</h2>
                        <span id="sim-mode-badge" class="hidden px-2.5 py-0.5 rounded-full bg-[#C62828] text-white text-[10px] font-extrabold uppercase tracking-wider animate-pulse">
                            SIMULATION MODE ACTIVE
                        </span>
                        <span id="sim-standby-badge" class="px-2.5 py-0.5 rounded-full bg-[#EAF2FB] text-[#153E75] text-[10px] font-bold uppercase tracking-wider">
                            Interactive Route Playback
                        </span>
                    </div>
                    <p class="text-[11px] text-[#64748B] mt-0.5">
                        Simulate cargo vessel voyages along database shipment routes and EtaService delay rules. Does not modify live AIS or actual shipment status.
                    </p>
                </div>
            </div>

            <!-- Speed & Control Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="sim-btn-play" onclick="playSimulation()"
                        class="btn-primary px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm">
                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                    <span>Play Simulation</span>
                </button>
                <button type="button" id="sim-btn-pause" onclick="pauseSimulation()" disabled
                        class="px-3 py-2 rounded-xl bg-[#EAF2FB] text-[#153E75] hover:bg-blue-100 disabled:opacity-40 text-xs font-semibold inline-flex items-center gap-1">
                    <i data-lucide="pause" class="w-3.5 h-3.5"></i>
                    <span>Pause</span>
                </button>
                <button type="button" id="sim-btn-resume" onclick="resumeSimulation()" disabled
                        class="px-3 py-2 rounded-xl bg-[#153E75] text-white hover:bg-[#0F2E59] disabled:opacity-40 text-xs font-semibold inline-flex items-center gap-1">
                    <i data-lucide="skip-forward" class="w-3.5 h-3.5"></i>
                    <span>Resume</span>
                </button>
                <button type="button" id="sim-btn-reset" onclick="resetSimulation()"
                        class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#153E75] text-[#153E75] text-xs font-semibold inline-flex items-center gap-1">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>
                <button type="button" id="sim-btn-stop" onclick="stopSimulation()"
                        class="px-3 py-2 rounded-xl bg-red-50 border border-red-200 hover:bg-red-100 text-[#C62828] text-xs font-semibold inline-flex items-center gap-1">
                    <i data-lucide="square" class="w-3.5 h-3.5"></i>
                    <span>Stop Simulation</span>
                </button>
            </div>
        </div>

        <!-- Shipment, Scenario, Speed Controls & Progress Bar -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label for="sim-shipment-select" class="block text-[11px] font-semibold text-[#153E75] mb-1">Select Shipment (Database)</label>
                <select id="sim-shipment-select" onchange="loadSimulationData()" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    @forelse($mapRoutes as $r)
                        <option value="{{ $r['id'] }}">
                            {{ $r['shipment_number'] }} · {{ $r['origin']['city'] }} → {{ $r['destination']['city'] }} ({{ $r['transport_mode'] }})
                        </option>
                    @empty
                        <option value="">No shipments available</option>
                    @endforelse
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sim-scenario-select" class="block text-[11px] font-semibold text-[#153E75] mb-1">Delay & Disruption Scenario</label>
                <select id="sim-scenario-select" onchange="loadSimulationData()" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    @foreach($simulationScenarios as $sKey => $sDef)
                        <option value="{{ $sKey }}">{{ $sDef['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="sim-speed-select" class="block text-[11px] font-semibold text-[#153E75] mb-1">Speed Control</label>
                <select id="sim-speed-select" onchange="setSimulationSpeed(this.value)" class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold text-[#153E75]">
                    <option value="1">1x Normal</option>
                    <option value="2">2x Fast</option>
                    <option value="5">5x Faster</option>
                    <option value="10">10x Very Fast</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <div class="flex items-center justify-between text-[11px] font-semibold text-[#153E75] mb-1">
                    <span>Voyage Progress</span>
                    <span id="sim-progress-pct" class="font-extrabold text-[#C62828]">0%</span>
                </div>
                <div class="w-full h-3 rounded-full bg-slate-100 border border-slate-200 overflow-hidden">
                    <div id="sim-progress-bar" class="h-full rounded-full bg-gradient-to-r from-[#153E75] to-[#C62828] transition-all duration-100" style="width: 0%"></div>
                </div>
            </div>
        </div>

        <!-- Live Simulation Telemetry + Simulation Timeline -->
        <div id="sim-workspace" class="grid lg:grid-cols-12 gap-4 pt-3 border-t border-slate-100">
            <!-- Telemetry Info Card -->
            <div class="lg:col-span-7 space-y-3">
                <div id="sim-delay-alert" class="hidden px-3.5 py-2.5 rounded-xl bg-red-50 border border-red-200 text-xs text-[#C62828] flex items-start gap-2">
                    <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <div>
                        <div id="sim-delay-title" class="font-bold">Simulated Delay Active</div>
                        <div id="sim-delay-desc" class="text-[11px] text-slate-700 mt-0.5"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Shipment Number</div>
                        <div id="sim-info-shipment" class="font-extrabold text-[#153E75] mt-0.5">—</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Active Transport & Vehicle</div>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span id="sim-info-mode-badge" class="px-1.5 py-0.5 rounded bg-[#153E75] text-white text-[10px] font-extrabold">SEA</span>
                            <span id="sim-info-vessel" class="font-bold text-[#153E75] truncate">—</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Current Status</div>
                        <div id="sim-info-status" class="font-extrabold text-[#C62828] mt-0.5">CREATED</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Origin Port</div>
                        <div id="sim-info-origin" class="font-semibold text-slate-800 mt-0.5 truncate">—</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Destination Port</div>
                        <div id="sim-info-destination" class="font-semibold text-slate-800 mt-0.5 truncate">—</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Current Position</div>
                        <div id="sim-info-position" class="font-mono font-bold text-[#153E75] mt-0.5">—</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Distance Progress</div>
                        <div id="sim-info-distance" class="font-bold text-[#153E75] mt-0.5">0 / 0 nm</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Estimated Arrival (Sim)</div>
                        <div id="sim-info-eta" class="font-bold text-[#153E75] mt-0.5">—</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-[10px] text-[#64748B]">Simulation Speed</div>
                        <div id="sim-info-speed" class="font-bold text-[#153E75] mt-0.5">1x Normal</div>
                    </div>
                </div>
            </div>

            <!-- Interactive Simulation Tracking Timeline -->
            <div class="lg:col-span-5 rounded-2xl bg-[#F5F7FA] border border-slate-200 p-3.5 max-h-[245px] overflow-y-auto">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-xs font-bold text-[#153E75]">Simulation Tracking Timeline</span>
                    <span id="sim-checkpoint-notice" class="text-[10px] font-semibold text-[#C62828]">Ready</span>
                </div>
                <div id="sim-timeline-container" class="relative pl-5 border-l-2 border-[#153E75]/20 space-y-3">
                    <p class="text-xs text-[#64748B]">Select a shipment above to initialize route simulation.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Interactive Map + Side Information Panel -->
    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <!-- Wide Map Canvas -->
        <div class="lg:col-span-8 card-clean p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-[#153E75]">Global Maritime & Cargo Map</span>
                    <span id="visible-vessel-pill" class="px-2 py-0.5 rounded-full bg-[#EAF2FB] text-[#153E75] text-[11px] font-bold">
                        {{ count($initialVessels) }} vessels shown
                    </span>
                    <span id="map-sim-banner" class="hidden px-2.5 py-0.5 rounded-full bg-[#C62828] text-white text-[10px] font-extrabold uppercase">
                        SIMULATION MODE · <span id="map-sim-mode-text">SEA</span>
                    </span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="text-[11px] text-[#64748B]">Leaflet.js &copy; OpenStreetMap contributors</span>
                    <button type="button" onclick="resetWorldView()"
                            class="px-2.5 py-1 rounded-lg bg-[#F5F7FA] border border-slate-200 hover:border-[#153E75] text-[#153E75] text-[11px] font-semibold inline-flex items-center gap-1">
                        <i data-lucide="globe" class="w-3 h-3"></i>
                        <span>World View</span>
                    </button>
                </div>
            </div>
            <div id="global-map" class="w-full h-[580px] rounded-xl border border-slate-200 z-0"></div>
        </div>

        <!-- Side Information Panel (Vessel Inspector + Shipments) -->
        <div class="lg:col-span-4 card-clean p-4 flex flex-col max-h-[640px]">
            <!-- Panel Switch Tabs -->
            <div class="grid grid-cols-3 gap-1 p-1 rounded-xl bg-[#F5F7FA] border border-slate-200 mb-3 shrink-0">
                <button type="button" id="tab-btn-vessels" onclick="switchSideTab('vessels')"
                        class="py-2 rounded-lg text-xs font-bold transition bg-[#153E75] text-white">
                    Vessels (<span id="tab-vessel-count">{{ count($initialVessels) }}</span>)
                </button>
                <button type="button" id="tab-btn-ports" onclick="switchSideTab('ports')"
                        class="py-2 rounded-lg text-xs font-bold transition text-[#153E75] hover:bg-white">
                    Ports (<span id="tab-port-count">{{ $ports->count() }}</span>)
                </button>
                <button type="button" id="tab-btn-shipments" onclick="switchSideTab('shipments')"
                        class="py-2 rounded-lg text-xs font-bold transition text-[#153E75] hover:bg-white">
                    Shipments ({{ $shipments->count() }})
                </button>
            </div>

            <!-- Tab 1: Vessel Detail Card + Vessel List -->
            <div id="side-tab-vessels" class="flex-1 overflow-y-auto space-y-3 pr-1">
                <!-- Selected Vessel Information Panel -->
                <div id="vessel-detail-panel" class="hidden rounded-2xl border border-[#153E75]/20 bg-[#EAF2FB]/40 p-4 space-y-3">
                    <!-- Filled dynamically by JS when a marker or list item is clicked -->
                </div>

                <div id="vessel-empty-prompt" class="rounded-xl border border-dashed border-slate-300 bg-[#F5F7FA] p-3 text-center text-xs text-[#64748B]">
                    Click any vessel marker on the map or select a vessel below to inspect full AIS telemetry.
                </div>

                <div id="vessel-list-container" class="space-y-2">
                    <!-- Rendered dynamically from initialVessels & filter responses -->
                </div>
            </div>

            <!-- Tab 2: International Ports Directory -->
            <div id="side-tab-ports" class="hidden flex-1 overflow-y-auto space-y-2 pr-1">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-bold text-[#153E75]">International Sea Ports</span>
                    <button type="button" onclick="clearPortFilters()" class="text-xs font-semibold text-[#C62828] hover:underline">Show All</button>
                </div>
                <div id="port-list-container" class="space-y-2">
                    <!-- Rendered dynamically from filteredPorts -->
                </div>
            </div>

            <!-- Tab 3: SASKEH CARGO Shipments Linked to Map -->
            <div id="side-tab-shipments" class="hidden flex-1 overflow-y-auto space-y-2.5 pr-1">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-bold text-[#153E75]">SASKEH CARGO Shipments</span>
                    <button type="button" onclick="showAllRoutes()" class="text-xs font-semibold text-[#C62828] hover:underline">Show All Routes</button>
                </div>

                <!-- Shipment Search & Status Filter on Map -->
                <div class="grid grid-cols-12 gap-1.5">
                    <input id="map-shipment-search" type="text" oninput="filterMapShipments()" placeholder="Search shipment # / route..."
                           class="col-span-7 px-2.5 py-1.5 rounded-lg bg-[#F5F7FA] border border-slate-200 text-[11px] font-medium text-slate-800">
                    <select id="map-shipment-status" onchange="filterMapShipments()"
                            class="col-span-5 px-2 py-1.5 rounded-lg bg-[#F5F7FA] border border-slate-200 text-[11px] font-semibold text-[#153E75]">
                        <option value="">All Status</option>
                        @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELAYED', 'EXCEPTION', 'DELIVERED'] as $stOpt)
                            <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="shipment-detail-panel" class="hidden rounded-2xl border border-[#C62828]/25 bg-red-50/30 p-3.5 space-y-2"></div>

                @forelse($mapRoutes as $route)
                    <div class="map-shipment-card p-3 rounded-xl border border-slate-200 hover:border-[#153E75] hover:bg-[#EAF2FB]/40 transition"
                         data-shipment-number="{{ strtolower($route['shipment_number']) }}"
                         data-shipment-route="{{ strtolower($route['origin']['city'] . ' ' . $route['destination']['city'] . ' ' . $route['carrier']) }}"
                         data-shipment-status="{{ $route['status'] }}">
                        <button type="button" onclick="focusRoute({{ $route['id'] }})" class="w-full text-left">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-xs text-[#153E75]">{{ $route['shipment_number'] }}</span>
                                <x-status-badge :status="$route['status']" />
                            </div>
                            <div class="text-xs font-medium text-slate-700 mt-1">{{ $route['origin']['city'] }} → {{ $route['destination']['city'] }}</div>
                            <div class="text-[11px] text-[#64748B] mt-0.5">
                                {{ $route['carrier'] }} · ETA: {{ $route['eta'] ?? 'TBD' }}
                            </div>
                            @if($route['vessel'])
                                <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#EAF2FB] text-[#153E75] text-[10px] font-bold">
                                    <i data-lucide="ship" class="w-3 h-3"></i>
                                    <span>{{ $route['vessel']['name'] }} (MMSI {{ $route['vessel']['mmsi'] }})</span>
                                </div>
                            @else
                                <div class="mt-1 text-[10px] text-[#64748B]">Mode: {{ $route['transport_mode'] }} · No AIS vessel assigned</div>
                            @endif
                        </button>
                        <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between">
                            <a href="{{ $route['detail_url'] }}" class="text-[11px] font-semibold text-[#153E75] hover:underline">Details</a>
                            <button type="button" onclick="startSimulationForShipment({{ $route['id'] }})"
                                    class="px-2.5 py-1 rounded-lg bg-[#C62828] text-white text-[10px] font-bold hover:bg-[#A81F1F] transition">
                                Simulate Voyage
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B] p-3">No shipments available.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Bottom Dashboard: Regional Breakdown (Ports & Vessels) + Latest Vessel Updates -->
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 card-clean p-5 space-y-5">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-[#153E75]">International Ports by Region</h2>
                    <span class="text-[11px] font-bold text-[#C62828]">Total: {{ $ports->count() }} Ports</span>
                </div>
                <div class="space-y-2">
                    @foreach($portStatsByRegion as $pReg => $pCount)
                        @php
                            $pPct = $ports->count() > 0 ? round(($pCount / $ports->count()) * 100) : 0;
                        @endphp
                        <button type="button" onclick="quickFilterPortRegion(@js($pReg))" class="w-full text-left group">
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-[#153E75] group-hover:text-[#C62828] transition">{{ $pReg }}</span>
                                <span class="font-bold text-slate-700">{{ $pCount }} ports</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-[#C62828]" style="width: {{ $pPct }}%"></div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h2 class="text-sm font-bold text-[#153E75] mb-3">Vessels by Maritime Region</h2>
                <div id="region-breakdown-container" class="space-y-2.5">
                @forelse($stats['by_region'] as $region => $count)
                    @php
                        $pct = $stats['total_available'] > 0 ? round(($count / $stats['total_available']) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-[#153E75]">{{ $region }}</span>
                            <span class="font-bold text-slate-700">{{ $count }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-[#153E75]" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#64748B]">No vessel regional data available yet.</p>
                @endforelse
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 card-clean p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-[#153E75]">Latest AIS Vessel Reports</h2>
                <span class="text-[11px] text-[#64748B]">Sorted by most recent AIS timestamp</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-[#64748B] border-b border-slate-200">
                            <th class="pb-2 font-semibold">Vessel</th>
                            <th class="pb-2 font-semibold">Type</th>
                            <th class="pb-2 font-semibold">Destination</th>
                            <th class="pb-2 font-semibold">State / Origin</th>
                            <th class="pb-2 font-semibold text-right">Last AIS</th>
                        </tr>
                    </thead>
                    <tbody id="latest-vessels-tbody" class="divide-y divide-slate-100">
                        @forelse($stats['latest_vessels'] as $lv)
                            <tr class="hover:bg-[#EAF2FB]/40 cursor-pointer" onclick="selectVesselById({{ $lv['id'] }})">
                                <td class="py-2.5">
                                    <div class="font-bold text-[#153E75]">{{ $lv['name'] }}</div>
                                    <div class="text-[10px] text-[#64748B]">MMSI: {{ $lv['mmsi'] }}</div>
                                </td>
                                <td class="py-2.5 text-slate-700">{{ $lv['vessel_type'] }}</td>
                                <td class="py-2.5 text-slate-700">{{ $lv['destination_port'] ?? 'Not reported' }}</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $lv['freshness'] === 'live' ? 'bg-emerald-50 text-emerald-700' : ($lv['freshness'] === 'stale' ? 'bg-red-50 text-[#C62828]' : 'bg-amber-50 text-amber-800') }}">
                                        {{ strtoupper($lv['freshness']) }} · {{ $lv['movement_state'] }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right text-[#64748B]">{{ $lv['last_ais_human'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-center text-[#64748B]">No vessel telemetry recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet-markercluster/leaflet.markercluster.js') }}"></script>
<script>
const routes = @json($mapRoutes);
const allPorts = @json($ports);
const portCountriesAll = @json($portCountries);
const portCountriesByRegion = @json($portCountriesByRegion);
let currentPorts = allPorts;
let currentVessels = @json($initialVessels);

let map;
let vesselLayerGroup;
let trackLayerGroup;
let portLayerGroup;
let routeLayerGroup;
let routeLayers = {};
let vesselMarkers = {};
let portMarkers = {};
let selectedVesselId = null;

function escHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function getFreshnessBadge(freshness) {
    const f = String(freshness || 'historical').toLowerCase();
    if (f === 'live') {
        return '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">Live AIS</span>';
    }
    if (f === 'stale') {
        return '<span class="px-2 py-0.5 rounded-full bg-red-100 text-[#C62828] text-[10px] font-bold uppercase">Stale Signal</span>';
    }
    if (f === 'demonstration') {
        return '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">Demo Reference</span>';
    }
    return '<span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-bold uppercase">Historical</span>';
}

function vesselColor(v) {
    const hasAlertShipment = Array.isArray(v.linked_shipments) && v.linked_shipments.some(s => s.status === 'DELAYED' || s.status === 'EXCEPTION');
    if (v.vessel_type === 'Tanker' || hasAlertShipment) {
        return '#C62828';
    }
    if (v.freshness === 'stale' || v.freshness === 'demonstration' || v.freshness === 'historical') {
        return v.freshness === 'live' ? '#153E75' : '#D97706';
    }
    return '#153E75';
}

function buildShipIcon(v, isSelected = false) {
    const heading = Number(v.course ?? v.heading ?? 0);
    const fill = vesselColor(v);
    const ring = isSelected ? 'filter: drop-shadow(0 0 6px rgba(198,40,40,0.85));' : 'filter: drop-shadow(0 2px 4px rgba(15,46,89,0.35));';
    const size = isSelected ? 34 : 26;

    const svg = `
        <div style="width:${size}px;height:${size}px;display:flex;align-items:center;justify-content:center;transform:rotate(${heading}deg);${ring}">
            <svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2L17.5 14.5L15 21H9L6.5 14.5L12 2Z" fill="${fill}" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
                <circle cx="12" cy="11" r="1.7" fill="#FFFFFF"/>
            </svg>
        </div>
    `;

    return L.divIcon({
        className: 'saskeh-vessel-icon',
        html: svg,
        iconSize: [size, size],
        iconAnchor: [size / 2, size / 2],
        popupAnchor: [0, -size / 2],
    });
}

function buildPortIcon() {
    return L.divIcon({
        className: 'saskeh-port-icon',
        html: `<div style="width:18px;height:18px;border-radius:9999px;background:#153E75;border:2px solid #FFFFFF;box-shadow:0 1px 5px rgba(21,62,117,0.45);display:flex;align-items:center;justify-content:center;" title="International Port">
                <svg viewBox="0 0 24 24" width="10" height="10" fill="none" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="5" r="2.2"></circle>
                    <line x1="12" y1="7.5" x2="12" y2="20"></line>
                    <path d="M5 13a7 7 0 0 0 14 0"></path>
                    <line x1="8" y1="11" x2="16" y2="11"></line>
                </svg>
               </div>`,
        iconSize: [18, 18],
        iconAnchor: [9, 9],
        popupAnchor: [0, -9],
    });
}

function renderPorts(portsToRender = currentPorts, fitToFiltered = false) {
    portLayerGroup.clearLayers();
    portMarkers = {};
    const markers = [];

    portsToRender.forEach(p => {
        const marker = L.marker([p.lat, p.lng], { icon: buildPortIcon(), title: `${p.name} (${p.code})` });
        marker.bindPopup(`
            <div class="text-xs min-w-[205px] space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-[#153E75] text-white text-[10px] font-extrabold">${escHtml(p.code)}</span>
                    <span class="px-2 py-0.5 rounded-md bg-red-50 text-[#C62828] text-[10px] font-bold">${escHtml(p.region)}</span>
                </div>
                <div class="font-bold text-[#153E75] text-sm leading-snug">${escHtml(p.name)}</div>
                <div class="text-slate-700 font-medium">${escHtml(p.city)}, ${escHtml(p.country)}</div>
                ${p.address ? `<div class="text-[11px] text-[#64748B]">${escHtml(p.address)}</div>` : ''}
                <div class="text-[10px] font-mono text-[#64748B] pt-1 border-t border-slate-100">
                    Coords: ${p.lat.toFixed(4)}, ${p.lng.toFixed(4)}
                </div>
            </div>
        `);

        portMarkers[p.id] = marker;
        markers.push(marker);
    });

    portLayerGroup.addLayers(markers);
    renderPortList(portsToRender);

    const portPill = document.getElementById('visible-port-pill');
    const portTabCount = document.getElementById('tab-port-count');
    if (portPill) portPill.textContent = `${portsToRender.length} ports shown`;
    if (portTabCount) portTabCount.textContent = portsToRender.length;

    if (fitToFiltered && portsToRender.length > 0 && map) {
        const bounds = L.latLngBounds(portsToRender.map(p => [p.lat, p.lng]));
        map.fitBounds(bounds, { padding: [45, 45], maxZoom: 6 });
    }
}

function renderPortList(portsToRender) {
    const container = document.getElementById('port-list-container');
    if (!container) return;

    if (!portsToRender.length) {
        container.innerHTML = `<div class="p-4 rounded-xl bg-[#F5F7FA] text-center text-xs text-[#64748B]">No ports matched your search or region filter.</div>`;
        return;
    }

    container.innerHTML = portsToRender.map(p => `
        <button type="button" onclick="focusPortById(${p.id})"
                class="w-full text-left p-2.5 rounded-xl border border-slate-200 hover:border-[#153E75] hover:bg-[#EAF2FB]/40 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-xs text-[#153E75] truncate">${escHtml(p.name)}</span>
                <span class="px-1.5 py-0.5 rounded bg-[#EAF2FB] text-[#153E75] text-[10px] font-extrabold shrink-0">${escHtml(p.code)}</span>
            </div>
            <div class="flex items-center justify-between text-[11px] text-[#64748B] mt-1">
                <span class="truncate">${escHtml(p.city)}, ${escHtml(p.country)}</span>
                <span class="text-[10px] font-semibold text-[#C62828] shrink-0 ml-2">${escHtml(p.region)}</span>
            </div>
        </button>
    `).join('');
}

function focusPortById(id) {
    const port = currentPorts.find(p => Number(p.id) === Number(id)) || allPorts.find(p => Number(p.id) === Number(id));
    if (!port) return;

    const portsToggle = document.getElementById('toggle-ports');
    if (portsToggle && !portsToggle.checked) {
        portsToggle.checked = true;
        toggleMapLayers();
    }

    const marker = portMarkers[port.id];
    if (marker && portLayerGroup) {
        portLayerGroup.zoomToShowLayer(marker, () => {
            map.setView([port.lat, port.lng], Math.max(map.getZoom(), 9), { animate: true });
            marker.openPopup();
        });
    } else {
        map.setView([port.lat, port.lng], 9, { animate: true });
    }
}

function updateCountryDropdownForRegion(region) {
    const countrySelect = document.getElementById('port-filter-country');
    if (!countrySelect) return;

    const currentCountry = countrySelect.value;
    const countries = (region && region !== 'all' && portCountriesByRegion[region])
        ? portCountriesByRegion[region]
        : portCountriesAll;

    countrySelect.innerHTML = `<option value="all">All Countries (${countries.length})</option>` +
        countries.map(c => `<option value="${escHtml(c)}">${escHtml(c)}</option>`).join('');

    if (countries.includes(currentCountry)) {
        countrySelect.value = currentCountry;
    } else {
        countrySelect.value = 'all';
    }
}

function updatePortRegionPills(activeRegion) {
    document.querySelectorAll('.port-region-pill').forEach(btn => {
        const reg = btn.getAttribute('data-port-region-pill');
        if (reg === activeRegion) {
            btn.className = 'port-region-pill px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#153E75] text-white transition';
        } else {
            btn.className = 'port-region-pill px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#F5F7FA] border border-slate-200 text-[#153E75] hover:border-[#153E75] transition';
        }
    });
}

function onPortRegionChange() {
    const region = document.getElementById('port-filter-region').value;
    updateCountryDropdownForRegion(region);
    updatePortRegionPills(region);
    applyPortFilters(true);
}

function quickFilterPortRegion(region) {
    const regionSelect = document.getElementById('port-filter-region');
    if (regionSelect) regionSelect.value = region;
    updateCountryDropdownForRegion(region);
    updatePortRegionPills(region);
    switchSideTab('ports');
    applyPortFilters(true);
}

function applyPortFilters(fitToFiltered = false) {
    const q = (document.getElementById('port-filter-search')?.value || '').trim().toLowerCase();
    const region = document.getElementById('port-filter-region')?.value || 'all';
    const country = document.getElementById('port-filter-country')?.value || 'all';

    currentPorts = allPorts.filter(p => {
        if (region !== 'all' && p.region !== region) return false;
        if (country !== 'all' && p.country !== country) return false;
        if (q !== '') {
            const hay = `${p.name} ${p.code} ${p.city} ${p.country} ${p.region}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    const portsToggle = document.getElementById('toggle-ports');
    if (portsToggle && !portsToggle.checked) {
        portsToggle.checked = true;
        toggleMapLayers();
    }

    renderPorts(currentPorts, fitToFiltered || q !== '' || country !== 'all');
}

function clearPortFilters() {
    const searchEl = document.getElementById('port-filter-search');
    const regionEl = document.getElementById('port-filter-region');
    if (searchEl) searchEl.value = '';
    if (regionEl) regionEl.value = 'all';
    updateCountryDropdownForRegion('all');
    updatePortRegionPills('all');
    currentPorts = allPorts;
    renderPorts(currentPorts, false);
    resetWorldView();
}

function renderVessels(vessels) {
    vesselLayerGroup.clearLayers();
    trackLayerGroup.clearLayers();
    vesselMarkers = {};

    vessels.forEach(v => {
        const isSelected = Number(selectedVesselId) === Number(v.id);
        const marker = L.marker([v.latitude, v.longitude], { icon: buildShipIcon(v, isSelected) });

        const speedText = v.speed_knots !== null ? `${v.speed_knots} kn` : 'N/A';
        const courseText = v.course !== null ? `${v.course}°` : 'N/A';

        marker.bindPopup(`
            <div class="text-xs min-w-[210px] space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <strong class="text-[#153E75] text-sm">${escHtml(v.name)}</strong>
                    ${getFreshnessBadge(v.freshness)}
                </div>
                <div class="text-[#64748B]">${escHtml(v.vessel_type)} · ${escHtml(v.flag_country || 'Unknown Flag')}</div>
                <div class="grid grid-cols-2 gap-1 bg-[#F5F7FA] p-2 rounded-lg text-[11px]">
                    <div><span class="text-[#64748B]">MMSI:</span> <strong>${escHtml(v.mmsi)}</strong></div>
                    <div><span class="text-[#64748B]">IMO:</span> <strong>${escHtml(v.imo || 'N/A')}</strong></div>
                    <div><span class="text-[#64748B]">Speed:</span> <strong>${speedText}</strong></div>
                    <div><span class="text-[#64748B]">Course:</span> <strong>${courseText}</strong></div>
                </div>
                <div class="text-[11px]"><span class="text-[#64748B]">Dest:</span> <strong>${escHtml(v.destination_port || 'Not reported')}</strong></div>
                <div class="text-[10px] text-[#64748B]">AIS Update: ${escHtml(v.last_ais_at || 'N/A')} (${escHtml(v.last_ais_human)})</div>
                <div class="pt-1 flex items-center justify-between gap-2">
                    <button type="button" onclick="selectVesselById(${v.id})" class="text-[11px] font-bold text-[#153E75] hover:underline">Inspect Panel</button>
                    <a href="${escHtml(v.detail_url)}" class="px-2.5 py-1 rounded-lg bg-[#C62828] text-white text-[11px] font-semibold">View Details</a>
                </div>
            </div>
        `);

        marker.on('click', () => {
            showVesselInPanel(v);
        });

        marker.addTo(vesselLayerGroup);
        vesselMarkers[v.id] = marker;

        // Draw track polyline if route positions exist
        if (Array.isArray(v.track) && v.track.length > 1) {
            const pts = v.track.map(p => [p.lat, p.lng]);
            L.polyline(pts, {
                color: vesselColor(v),
                weight: isSelected ? 3 : 1.8,
                opacity: isSelected ? 0.9 : 0.45,
                dashArray: '4, 6',
            }).addTo(trackLayerGroup);
        }
    });

    renderVesselList(vessels);
    document.getElementById('visible-vessel-pill').textContent = `${vessels.length} vessels shown`;
    document.getElementById('tab-vessel-count').textContent = vessels.length;
}

function renderVesselList(vessels) {
    const container = document.getElementById('vessel-list-container');
    if (!vessels.length) {
        container.innerHTML = `<div class="p-4 rounded-xl bg-[#F5F7FA] text-center text-xs text-[#64748B]">No vessels matched your filters.</div>`;
        return;
    }

    container.innerHTML = vessels.map(v => {
        const activeClass = Number(selectedVesselId) === Number(v.id)
            ? 'border-[#153E75] bg-[#EAF2FB]/60'
            : 'border-slate-200 hover:border-[#153E75] hover:bg-[#EAF2FB]/30';
        const speedText = v.speed_knots !== null ? `${v.speed_knots} kn` : 'N/A';

        return `
            <button type="button" onclick="selectVesselById(${v.id})"
                    class="w-full text-left p-3 rounded-xl border transition ${activeClass}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-xs text-[#153E75] truncate">${escHtml(v.name)}</div>
                        <div class="text-[11px] text-[#64748B]">MMSI ${escHtml(v.mmsi)} · ${escHtml(v.vessel_type)}</div>
                    </div>
                    ${getFreshnessBadge(v.freshness)}
                </div>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-700">
                    <span class="truncate">Dest: <strong>${escHtml(v.destination_port || 'N/A')}</strong></span>
                    <span class="font-semibold text-[#153E75] shrink-0 ml-2">${speedText}</span>
                </div>
                <div class="mt-0.5 flex items-center justify-between text-[10px] text-[#64748B]">
                    <span>${escHtml(v.region || 'Global')}</span>
                    <span>${escHtml(v.last_ais_human)}</span>
                </div>
            </button>
        `;
    }).join('');
}

function showVesselInPanel(v) {
    selectedVesselId = v.id;
    switchSideTab('vessels');

    const panel = document.getElementById('vessel-detail-panel');
    const prompt = document.getElementById('vessel-empty-prompt');
    prompt.classList.add('hidden');
    panel.classList.remove('hidden');

    const shipmentsHtml = (v.linked_shipments && v.linked_shipments.length > 0)
        ? `<div class="pt-2 border-t border-blue-200/70 space-y-1.5">
                <div class="text-[11px] font-bold text-[#153E75]">Linked SASKEH Shipments</div>
                ${v.linked_shipments.map(s => `
                    <a href="${escHtml(s.url)}" class="block p-2 rounded-lg bg-white border border-slate-200 hover:border-[#C62828] text-[11px]">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#153E75]">${escHtml(s.shipment_number)}</span>
                            <span class="font-bold text-[#C62828]">${escHtml(s.status)}</span>
                        </div>
                        <div class="text-[#64748B]">${escHtml(s.origin)} → ${escHtml(s.destination)} · ETA: ${escHtml(s.eta || 'TBD')}</div>
                    </a>
                `).join('')}
           </div>`
        : '';

    panel.innerHTML = `
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="text-sm font-extrabold text-[#153E75]">${escHtml(v.name)}</div>
                <div class="text-[11px] text-[#64748B]">${escHtml(v.vessel_type)} · ${escHtml(v.flag_country || 'Flag N/A')}</div>
            </div>
            ${getFreshnessBadge(v.freshness)}
        </div>

        <div class="grid grid-cols-2 gap-2 text-[11px]">
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">MMSI</div>
                <div class="font-bold text-[#153E75]">${escHtml(v.mmsi)}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">IMO Number</div>
                <div class="font-bold text-[#153E75]">${escHtml(v.imo || 'Not reported')}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">Current Position</div>
                <div class="font-mono font-bold text-[#153E75]">${Number(v.latitude).toFixed(4)}, ${Number(v.longitude).toFixed(4)}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">Speed / Course</div>
                <div class="font-bold text-[#153E75]">${v.speed_knots !== null ? v.speed_knots + ' kn' : 'N/A'} / ${v.course !== null ? v.course + '°' : 'N/A'}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">Origin / Last Port</div>
                <div class="font-semibold text-slate-800 truncate">${escHtml(v.origin_port || 'Unavailable')}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">Destination</div>
                <div class="font-semibold text-slate-800 truncate">${escHtml(v.destination_port || 'Not reported')}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">AIS ETA</div>
                <div class="font-semibold text-slate-800">${escHtml(v.eta || 'Not reported')}</div>
            </div>
            <div class="bg-white rounded-lg p-2 border border-slate-200">
                <div class="text-[#64748B]">Last AIS Update</div>
                <div class="font-semibold text-slate-800">${escHtml(v.last_ais_at || 'N/A')}</div>
                <div class="text-[10px] text-[#64748B]">${escHtml(v.last_ais_human)}</div>
            </div>
        </div>

        ${shipmentsHtml}

        <div class="flex items-center gap-2 pt-1">
            <a href="${escHtml(v.detail_url)}" class="flex-1 btn-primary py-2 px-3 rounded-xl text-xs font-semibold text-center">
                View Details
            </a>
            <button type="button" onclick="focusVesselOnMap(${v.id})" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-[#153E75] hover:border-[#153E75]">
                Center Map
            </button>
        </div>
    `;

    renderVesselList(currentVessels);
}

function focusVesselOnMap(id) {
    const v = currentVessels.find(item => Number(item.id) === Number(id));
    if (!v) return;
    map.setView([v.latitude, v.longitude], 7, { animate: true });
    if (vesselMarkers[v.id]) {
        vesselMarkers[v.id].openPopup();
    }
}

function selectVesselById(id) {
    const v = currentVessels.find(item => Number(item.id) === Number(id));
    if (!v) return;
    showVesselInPanel(v);
    renderVessels(currentVessels);
    focusVesselOnMap(id);
}

function renderRoute(r) {
    const group = L.layerGroup();
    const origin = [r.origin.lat, r.origin.lng];
    const dest = [r.destination.lat, r.destination.lng];
    const pts = [origin];

    r.waypoints.forEach(w => {
        pts.push([w.lat, w.lng]);
        const color = (w.is_exception || w.status === 'DELAYED') ? '#C62828' : '#153E75';
        L.circleMarker([w.lat, w.lng], { radius: 5, color: '#FFFFFF', weight: 2, fillColor: color, fillOpacity: 0.95 })
            .bindPopup(`
                <div class="text-xs space-y-1 min-w-[190px]">
                    <div class="font-bold text-[#153E75]">${escHtml(r.shipment_number)} · ${escHtml(w.status)}</div>
                    <div class="font-semibold text-slate-800">${escHtml(w.location)}</div>
                    <div class="text-[11px] text-[#64748B]">${escHtml(w.description || '')}</div>
                    <div class="text-[10px] font-mono text-[#64748B]">Lat: ${Number(w.lat).toFixed(4)}, Lng: ${Number(w.lng).toFixed(4)}</div>
                    <div class="text-[10px] text-[#64748B]">Time: ${escHtml(w.time || 'N/A')}</div>
                </div>
            `)
            .addTo(group);
    });
    pts.push(dest);

    L.circleMarker(origin, { radius: 6, color: '#FFFFFF', weight: 2, fillColor: '#153E75', fillOpacity: 1 })
        .bindPopup(`
            <div class="text-xs space-y-1">
                <div class="font-bold text-[#153E75]">Origin (${escHtml(r.shipment_number)})</div>
                <div class="font-semibold">${escHtml(r.origin.name)}</div>
                <div class="text-[10px] font-mono text-[#64748B]">Lat: ${Number(r.origin.lat).toFixed(4)}, Lng: ${Number(r.origin.lng).toFixed(4)}</div>
            </div>
        `)
        .addTo(group);

    L.circleMarker(dest, { radius: 6, color: '#FFFFFF', weight: 2, fillColor: '#C62828', fillOpacity: 1 })
        .bindPopup(`
            <div class="text-xs space-y-1">
                <div class="font-bold text-[#C62828]">Destination (${escHtml(r.shipment_number)})</div>
                <div class="font-semibold">${escHtml(r.destination.name)}</div>
                <div class="text-[10px] font-mono text-[#64748B]">Lat: ${Number(r.destination.lat).toFixed(4)}, Lng: ${Number(r.destination.lng).toFixed(4)}</div>
            </div>
        `)
        .addTo(group);

    const lineColor = (r.is_delayed || r.status === 'EXCEPTION') ? '#C62828' : '#153E75';
    const polyline = L.polyline(pts, { color: lineColor, weight: 2.2, opacity: 0.7, dashArray: '5, 5' }).addTo(group);

    return { group, bounds: polyline.getBounds() };
}

function showAllRoutes() {
    Object.values(routeLayers).forEach(l => l.group.addTo(routeLayerGroup));
    document.getElementById('shipment-detail-panel').classList.add('hidden');
}

function filterMapShipments() {
    const q = (document.getElementById('map-shipment-search')?.value || '').trim().toLowerCase();
    const status = document.getElementById('map-shipment-status')?.value || '';

    document.querySelectorAll('.map-shipment-card').forEach(card => {
        const num = card.getAttribute('data-shipment-number') || '';
        const routeStr = card.getAttribute('data-shipment-route') || '';
        const st = card.getAttribute('data-shipment-status') || '';
        const matchesQuery = q === '' || num.includes(q) || routeStr.includes(q);
        const matchesStatus = status === '' || st === status;
        card.classList.toggle('hidden', !(matchesQuery && matchesStatus));
    });

    routes.forEach(r => {
        const matchesQuery = q === '' || r.shipment_number.toLowerCase().includes(q)
            || `${r.origin.city} ${r.destination.city} ${r.carrier}`.toLowerCase().includes(q);
        const matchesStatus = status === '' || r.status === status;
        const layer = routeLayers[r.id];
        if (!layer) return;
        if (matchesQuery && matchesStatus) {
            layer.group.addTo(routeLayerGroup);
        } else {
            routeLayerGroup.removeLayer(layer.group);
        }
    });
}

function focusRoute(id) {
    switchSideTab('shipments');
    document.getElementById('toggle-shipments').checked = true;
    toggleMapLayers();

    Object.entries(routeLayers).forEach(([rid, layer]) => {
        if (Number(rid) === Number(id)) {
            layer.group.addTo(routeLayerGroup);
            map.fitBounds(layer.bounds, { padding: [50, 50] });
        } else {
            routeLayerGroup.removeLayer(layer.group);
        }
    });

    const route = routes.find(r => Number(r.id) === Number(id));
    if (route) {
        const panel = document.getElementById('shipment-detail-panel');
        panel.classList.remove('hidden');
        const vesselHtml = route.vessel
            ? `<div class="p-2 rounded-lg bg-white border border-blue-200 text-[11px]">
                    <div class="font-bold text-[#153E75]">Carrying Vessel: ${escHtml(route.vessel.name)}</div>
                    <div class="text-[#64748B]">MMSI ${escHtml(route.vessel.mmsi)} · Pos: ${Number(route.vessel.lat).toFixed(3)}, ${Number(route.vessel.lng).toFixed(3)}</div>
                    <div class="text-[10px] text-[#64748B]">AIS (${escHtml(route.vessel.freshness)}): ${escHtml(route.vessel.last_ais_at || 'N/A')}</div>
               </div>`
            : `<div class="text-[11px] text-[#64748B]">No AIS vessel assigned to this shipment.</div>`;

        const timelineHtml = (route.timeline || []).map(ev => `
            <div class="text-[11px] border-l-2 border-[#153E75]/30 pl-2">
                <div class="font-bold text-[#153E75]">${escHtml(ev.status)} · <span class="font-normal text-[#64748B]">${escHtml(ev.time || '')}</span></div>
                <div class="text-slate-700">${escHtml(ev.location)}</div>
            </div>
        `).join('');

        panel.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="font-extrabold text-xs text-[#153E75]">${escHtml(route.shipment_number)}</span>
                <a href="${escHtml(route.detail_url)}" class="text-[11px] font-bold text-[#C62828] hover:underline">Open Shipment →</a>
            </div>
            <div class="text-[11px] text-slate-700">${escHtml(route.origin.name)} → ${escHtml(route.destination.name)}</div>
            <div class="text-[11px] text-[#64748B]">ETA: <strong>${escHtml(route.eta || 'TBD')}</strong></div>
            ${vesselHtml}
            <div class="space-y-1.5 pt-1">${timelineHtml}</div>
        `;
    }
}

function switchSideTab(tab) {
    const tabs = {
        vessels: { btn: document.getElementById('tab-btn-vessels'), panel: document.getElementById('side-tab-vessels') },
        ports: { btn: document.getElementById('tab-btn-ports'), panel: document.getElementById('side-tab-ports') },
        shipments: { btn: document.getElementById('tab-btn-shipments'), panel: document.getElementById('side-tab-shipments') },
    };

    Object.entries(tabs).forEach(([key, el]) => {
        if (!el.btn || !el.panel) return;
        if (key === tab) {
            el.panel.classList.remove('hidden');
            el.btn.className = 'py-2 rounded-lg text-xs font-bold transition bg-[#153E75] text-white';
        } else {
            el.panel.classList.add('hidden');
            el.btn.className = 'py-2 rounded-lg text-xs font-bold transition text-[#153E75] hover:bg-white';
        }
    });
}

function toggleMapLayers() {
    const showPorts = document.getElementById('toggle-ports').checked;
    const showTracks = document.getElementById('toggle-tracks').checked;
    const showShipments = document.getElementById('toggle-shipments').checked;

    if (showPorts) portLayerGroup.addTo(map); else map.removeLayer(portLayerGroup);
    if (showTracks) trackLayerGroup.addTo(map); else map.removeLayer(trackLayerGroup);
    if (showShipments) routeLayerGroup.addTo(map); else map.removeLayer(routeLayerGroup);
}

function resetWorldView() {
    map.setView([15, 60], 2, { animate: true });
}

function updateStatsDashboard(stats) {
    document.getElementById('stat-total-available').textContent = stats.total_available;
    document.getElementById('stat-source-breakdown').textContent =
        `Live: ${stats.live_ais_count} · Hist: ${stats.historical_count} · Demo: ${stats.demonstration_count}`;
    document.getElementById('stat-underway').textContent = stats.underway_count;
    document.getElementById('stat-in-port').textContent = stats.in_port_count;
    document.getElementById('stat-stale').textContent = stats.stale_count;
}

async function applyVesselFilters() {
    const params = new URLSearchParams({
        search: document.getElementById('filter-search').value.trim(),
        vessel_type: document.getElementById('filter-type').value,
        region: document.getElementById('filter-region').value,
        data_source: document.getElementById('filter-source').value,
    });

    const res = await fetch(`{{ route('map.vessels.data') }}?${params.toString()}`, {
        headers: { 'Accept': 'application/json' },
    });
    if (!res.ok) return;

    const json = await res.json();
    if (json.success && json.data) {
        currentVessels = json.data.vessels || [];
        renderVessels(currentVessels);
        updateStatsDashboard(json.data.stats);

        if (currentVessels.length > 0) {
            const bounds = L.latLngBounds(currentVessels.map(v => [v.latitude, v.longitude]));
            map.fitBounds(bounds, { padding: [45, 45], maxZoom: 6 });
        }
    }
}

function clearVesselFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-type').value = 'all';
    document.getElementById('filter-region').value = 'all';
    document.getElementById('filter-source').value = 'all';
    selectedVesselId = null;
    document.getElementById('vessel-detail-panel').classList.add('hidden');
    document.getElementById('vessel-empty-prompt').classList.remove('hidden');
    applyVesselFilters();
    resetWorldView();
}

document.addEventListener('DOMContentLoaded', () => {
    map = L.map('global-map', { worldCopyJump: true }).setView([15, 60], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 18,
    }).addTo(map);
    L.control.scale({ imperial: false }).addTo(map);

    routeLayerGroup = L.layerGroup().addTo(map);
    trackLayerGroup = L.layerGroup().addTo(map);
    portLayerGroup = L.markerClusterGroup({
        maxClusterRadius: 42,
        spiderfyOnMaxZoom: true,
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true,
        iconCreateFunction: function (cluster) {
            const count = cluster.getChildCount();
            const isLarge = count >= 10;
            const size = isLarge ? 34 : 28;
            const cls = isLarge ? 'saskeh-port-cluster-badge cluster-lg' : 'saskeh-port-cluster-badge';
            return L.divIcon({
                html: `<div class="${cls}" style="width:${size}px;height:${size}px;">${count}</div>`,
                className: 'saskeh-port-cluster',
                iconSize: L.point(size, size),
            });
        },
    }).addTo(map);
    vesselLayerGroup = L.layerGroup().addTo(map);

    routes.forEach(r => {
        routeLayers[r.id] = renderRoute(r);
        routeLayers[r.id].group.addTo(routeLayerGroup);
    });

    updateCountryDropdownForRegion('all');
    renderPorts(currentPorts, false);
    renderVessels(currentVessels);
    initSimulationEngine();

    map.setView([18, 20], 2);
});

// ============================================================================
// CARGO SHIPMENT SIMULATION ENGINE (Smooth Leaflet Interpolation & Timeline)
// ============================================================================
const simUrlTemplate = @json(route('map.simulation.data', ['shipment' => '__ID__']));
let simLayerGroup = null;
let simShipMarker = null;
let simPlannedPolyline = null;
let simTraveledPolyline = null;

const simState = {
    data: null,
    active: false,
    playing: false,
    paused: false,
    speed: 1,
    segmentIndex: 0,
    segmentProgress: 0,
    pauseRemainingMs: 0,
    lastFrameTs: null,
    rafId: null,
    currentLat: 0,
    currentLng: 0,
    currentBearing: 0,
    currentMode: 'SEA',
    overallPct: 0,
    statusText: 'CREATED',
};

const modeMeta = {
    SEA: { label: 'Cargo Ship', badgeBg: '#153E75', lineDash: '7, 7', lineColor: '#153E75' },
    LAND: { label: 'Cargo Truck', badgeBg: '#0F2E59', lineDash: '10, 4, 2, 4', lineColor: '#0F2E59' },
    AIR: { label: 'Cargo Airplane', badgeBg: '#C62828', lineDash: '3, 6', lineColor: '#C62828' },
};

const speedLabels = {
    1: '1x Normal',
    2: '2x Fast',
    5: '5x Faster',
    10: '10x Very Fast',
};

function initSimulationEngine() {
    simLayerGroup = L.layerGroup().addTo(map);
    const select = document.getElementById('sim-shipment-select');
    if (select && select.value) {
        loadSimulationData(false);
    }
    updateSimulationButtons();
}

/**
 * Build dynamic SVG Leaflet DivIcon for SEA (Cargo Ship), LAND (Cargo Truck), or AIR (Cargo Plane).
 * Uses SASKEH CARGO Navy (#153E75), Red (#C62828), and White (#FFFFFF), rotating smoothly with bearing.
 */
function buildDynamicVehicleIcon(mode, bearing, isDelayed = false) {
    const normalizedMode = (mode === 'LAND' || mode === 'AIR') ? mode : 'SEA';
    const primaryColor = isDelayed ? '#C62828' : (normalizedMode === 'AIR' ? '#C62828' : '#153E75');
    const accentColor = primaryColor === '#C62828' ? '#153E75' : '#C62828';
    const shadow = 'filter:drop-shadow(0 3px 7px rgba(15,46,89,0.5));';

    let svg = '';
    if (normalizedMode === 'SEA') {
        // Cargo Ship SVG pointing North (0 deg)
        svg = `
            <svg viewBox="0 0 36 36" width="36" height="36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18 2L26 13.5L23.5 31.5C23.3 32.8 22.1 33.8 20.8 33.8H15.2C13.9 33.8 12.7 32.8 12.5 31.5L10 13.5L18 2Z" fill="${primaryColor}" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
                <rect x="14" y="13" width="8" height="10" rx="1.2" fill="#FFFFFF" fill-opacity="0.9"/>
                <rect x="15" y="14.5" width="6" height="3" rx="0.6" fill="${accentColor}"/>
                <rect x="15" y="18.8" width="6" height="3" rx="0.6" fill="${primaryColor}"/>
                <rect x="14.5" y="25" width="7" height="4" rx="1" fill="#FFFFFF"/>
            </svg>`;
    } else if (normalizedMode === 'LAND') {
        // Cargo Truck SVG pointing North (0 deg)
        svg = `
            <svg viewBox="0 0 36 36" width="36" height="36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="11.5" y="3" width="13" height="8.5" rx="2.5" fill="${accentColor}" stroke="#FFFFFF" stroke-width="1.8"/>
                <rect x="13.5" y="5" width="9" height="3" rx="0.8" fill="#FFFFFF"/>
                <rect x="10.5" y="12" width="15" height="20" rx="2" fill="${primaryColor}" stroke="#FFFFFF" stroke-width="1.8"/>
                <line x1="18" y1="14" x2="18" y2="29" stroke="#FFFFFF" stroke-width="1.4" stroke-dasharray="2.5 2"/>
                <circle cx="13" cy="4.2" r="1.1" fill="#FFFFFF"/>
                <circle cx="23" cy="4.2" r="1.1" fill="#FFFFFF"/>
            </svg>`;
    } else {
        // Cargo Airplane SVG pointing North (0 deg)
        svg = `
            <svg viewBox="0 0 36 36" width="36" height="36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18 2.5C19.4 2.5 20.5 4.2 20.5 6.5V13.5L32.5 20.5V23.8L20.5 19.6V27.5L25 30.8V33.2L18 31.2L11 33.2V30.8L15.5 27.5V19.6L3.5 23.8V20.5L15.5 13.5V6.5C15.5 4.2 16.6 2.5 18 2.5Z" fill="${primaryColor}" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
                <circle cx="18" cy="10" r="1.4" fill="#FFFFFF"/>
            </svg>`;
    }

    return L.divIcon({
        className: 'saskeh-vessel-icon',
        html: `<div data-transport-mode="${normalizedMode}" style="width:36px;height:36px;display:flex;align-items:center;justify-content:center;transform:rotate(${bearing}deg);${shadow}">${svg}</div>`,
        iconSize: [36, 36],
        iconAnchor: [18, 18],
    });
}

function computeBearing(lat1, lng1, lat2, lng2) {
    const toRad = d => (d * Math.PI) / 180;
    const toDeg = r => (r * 180) / Math.PI;
    const φ1 = toRad(lat1);
    const φ2 = toRad(lat2);
    const Δλ = toRad(lng2 - lng1);
    const y = Math.sin(Δλ) * Math.cos(φ2);
    const x = Math.cos(φ1) * Math.sin(φ2) - Math.sin(φ1) * Math.cos(φ2) * Math.cos(Δλ);
    return (toDeg(Math.atan2(y, x)) + 360) % 360;
}

async function loadSimulationData(fitBounds = true) {
    const shipmentId = document.getElementById('sim-shipment-select')?.value;
    const scenario = document.getElementById('sim-scenario-select')?.value || 'normal';
    if (!shipmentId) return;

    cancelAnimationFrame(simState.rafId);
    simState.playing = false;
    simState.paused = false;

    const url = simUrlTemplate.replace('__ID__', encodeURIComponent(shipmentId)) + `?scenario=${encodeURIComponent(scenario)}`;
    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;

    const json = await res.json();
    if (!json.success || !json.data) return;

    simState.data = json.data;
    simState.segmentIndex = 0;
    simState.segmentProgress = 0;
    simState.pauseRemainingMs = 0;
    simState.overallPct = 0;
    simState.statusText = 'CREATED';
    simState.currentMode = json.data.initial_transport_mode || 'SEA';

    const pts = simState.data.route_points;
    if (pts.length > 0) {
        simState.currentLat = pts[0].lat;
        simState.currentLng = pts[0].lng;
        simState.currentBearing = pts.length > 1 ? computeBearing(pts[0].lat, pts[0].lng, pts[1].lat, pts[1].lng) : 0;
        simState.currentMode = pts[0].transport_mode || simState.currentMode;
    }

    renderSimulationRouteOnMap(fitBounds);
    updateSimulationUI();
    updateSimulationButtons();
}

function renderSimulationRouteOnMap(fitBounds = true) {
    if (!simLayerGroup || !simState.data) return;
    simLayerGroup.clearLayers();

    const pts = simState.data.route_points;
    if (!pts.length) return;

    const latLngs = pts.map(p => [p.lat, p.lng]);
    const isDelayed = simState.data.scenario.is_delayed;

    // Render per-segment planned lines styled by transport_mode (SEA / LAND / AIR)
    const allSegBounds = L.latLngBounds(latLngs);
    for (let i = 0; i < pts.length - 1; i++) {
        const segMode = pts[i].transport_mode || 'SEA';
        const mStyle = modeMeta[segMode] || modeMeta.SEA;
        L.polyline(
            [[pts[i].lat, pts[i].lng], [pts[i + 1].lat, pts[i + 1].lng]],
            {
                color: isDelayed ? '#C62828' : mStyle.lineColor,
                weight: 3,
                opacity: 0.72,
                dashArray: mStyle.lineDash,
            }
        ).addTo(simLayerGroup);
    }

    simTraveledPolyline = L.polyline([[simState.currentLat, simState.currentLng]], {
        color: '#C62828',
        weight: 4,
        opacity: 0.95,
    }).addTo(simLayerGroup);

    pts.forEach((p, idx) => {
        const isEndpoint = idx === 0 || idx === pts.length - 1;
        const fillColor = p.is_exception || idx === pts.length - 1 ? '#C62828' : '#153E75';
        L.circleMarker([p.lat, p.lng], {
            radius: isEndpoint ? 7 : 5,
            color: '#FFFFFF',
            weight: 2,
            fillColor,
            fillOpacity: 1,
        }).bindPopup(`
            <div class="text-xs space-y-1">
                <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded bg-[#C62828] text-white text-[10px] font-bold">SIMULATION CHECKPOINT</span>
                    <span class="px-1.5 py-0.5 rounded bg-[#153E75] text-white text-[10px] font-bold">${escHtml(p.transport_mode || 'SEA')}</span>
                </div>
                <div class="font-bold text-[#153E75]">${escHtml(p.label)}</div>
                <div class="text-[#64748B]">${escHtml(p.stage_status)} · ${escHtml(p.sim_time)}</div>
                <div class="text-[11px] text-slate-700">${escHtml(p.description)}</div>
            </div>
        `).addTo(simLayerGroup);
    });

    simShipMarker = L.marker([simState.currentLat, simState.currentLng], {
        icon: buildDynamicVehicleIcon(simState.currentMode, simState.currentBearing, isDelayed),
        zIndexOffset: 1000,
    }).addTo(simLayerGroup);

    simShipMarker.bindPopup(() => `
        <div class="text-xs space-y-1">
            <div class="flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded bg-[#C62828] text-white text-[10px] font-bold">SIMULATION MODE</span>
                <span class="px-1.5 py-0.5 rounded bg-[#153E75] text-white text-[10px] font-bold">${escHtml(simState.currentMode)}</span>
            </div>
            <div class="font-bold text-[#153E75]">${escHtml((modeMeta[simState.currentMode] || modeMeta.SEA).label)}</div>
            <div>Shipment: <strong>${escHtml(simState.data.shipment.shipment_number)}</strong></div>
            <div>Status: <strong class="text-[#C62828]">${escHtml(simState.statusText)}</strong> (${Math.round(simState.overallPct)}%)</div>
        </div>
    `);

    if (fitBounds) {
        map.fitBounds(allSegBounds, { padding: [55, 55], maxZoom: 6 });
    }
}

function setSimulationModeVisuals(isActive) {
    simState.active = isActive;
    const modeBadge = document.getElementById('sim-mode-badge');
    const standbyBadge = document.getElementById('sim-standby-badge');
    const mapBanner = document.getElementById('map-sim-banner');
    if (isActive) {
        modeBadge?.classList.remove('hidden');
        standbyBadge?.classList.add('hidden');
        mapBanner?.classList.remove('hidden');
    } else {
        modeBadge?.classList.add('hidden');
        standbyBadge?.classList.remove('hidden');
        mapBanner?.classList.add('hidden');
    }
}

async function playSimulation() {
    if (!simState.data) {
        await loadSimulationData(true);
    }
    if (!simState.data || simState.data.route_points.length < 2) return;

    if (simState.overallPct >= 100) {
        resetSimulationStateOnly();
    }

    setSimulationModeVisuals(true);
    renderSimulationRouteOnMap(true);

    simState.playing = true;
    simState.paused = false;
    simState.statusText = 'PICKED_UP';
    simState.lastFrameTs = null;
    updateSimulationButtons();
    updateSimulationUI();

    cancelAnimationFrame(simState.rafId);
    simState.rafId = requestAnimationFrame(stepSimulationFrame);
}

function pauseSimulation() {
    if (!simState.playing) return;
    simState.playing = false;
    simState.paused = true;
    cancelAnimationFrame(simState.rafId);
    document.getElementById('sim-checkpoint-notice').textContent = 'Paused';
    updateSimulationButtons();
}

function resumeSimulation() {
    if (!simState.paused || !simState.data) return;
    setSimulationModeVisuals(true);
    simState.playing = true;
    simState.paused = false;
    simState.lastFrameTs = null;
    updateSimulationButtons();
    simState.rafId = requestAnimationFrame(stepSimulationFrame);
}

function resetSimulationStateOnly() {
    cancelAnimationFrame(simState.rafId);
    simState.playing = false;
    simState.paused = false;
    simState.segmentIndex = 0;
    simState.segmentProgress = 0;
    simState.pauseRemainingMs = 0;
    simState.overallPct = 0;
    simState.statusText = 'CREATED';
    if (simState.data && simState.data.route_points.length > 0) {
        const pts = simState.data.route_points;
        simState.currentLat = pts[0].lat;
        simState.currentLng = pts[0].lng;
        simState.currentBearing = pts.length > 1 ? computeBearing(pts[0].lat, pts[0].lng, pts[1].lat, pts[1].lng) : 0;
        simState.currentMode = pts[0].transport_mode || simState.data.initial_transport_mode || 'SEA';
    }
}

function resetSimulation() {
    resetSimulationStateOnly();
    renderSimulationRouteOnMap(true);
    document.getElementById('sim-checkpoint-notice').textContent = 'Reset to Origin';
    updateSimulationUI();
    updateSimulationButtons();
}

function stopSimulation() {
    resetSimulationStateOnly();
    setSimulationModeVisuals(false);
    if (simLayerGroup) simLayerGroup.clearLayers();
    document.getElementById('sim-checkpoint-notice').textContent = 'Stopped';
    updateSimulationUI();
    updateSimulationButtons();
    resetWorldView();
}

function setSimulationSpeed(val) {
    simState.speed = Number(val) || 1;
    document.getElementById('sim-info-speed').textContent = speedLabels[simState.speed] || `${simState.speed}x`;
}

async function startSimulationForShipment(shipmentId) {
    const select = document.getElementById('sim-shipment-select');
    if (select) {
        select.value = String(shipmentId);
    }
    await loadSimulationData(true);
    await playSimulation();
    document.getElementById('simulation-studio')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function stepSimulationFrame(ts) {
    if (!simState.playing || !simState.data) return;

    if (simState.lastFrameTs === null) {
        simState.lastFrameTs = ts;
        simState.rafId = requestAnimationFrame(stepSimulationFrame);
        return;
    }

    const dtMs = Math.min(100, ts - simState.lastFrameTs);
    simState.lastFrameTs = ts;

    const pts = simState.data.route_points;
    if (simState.segmentIndex >= pts.length - 1) {
        simState.playing = false;
        simState.overallPct = 100;
        simState.statusText = 'DELIVERED';
        document.getElementById('sim-checkpoint-notice').textContent = 'Arrived at Destination';
        updateSimulationUI();
        updateSimulationButtons();
        return;
    }

    // Handle temporary checkpoint pause
    if (simState.pauseRemainingMs > 0) {
        simState.pauseRemainingMs -= dtMs * Math.max(1, simState.speed * 0.65);
        if (simState.pauseRemainingMs > 0) {
            simState.rafId = requestAnimationFrame(stepSimulationFrame);
            return;
        }
        simState.pauseRemainingMs = 0;
    }

    // Base segment travel duration (4.2 seconds per segment at 1x speed)
    const baseSegmentMs = 4200;
    const stepDelta = (dtMs * simState.speed) / baseSegmentMs;
    simState.segmentProgress += stepDelta;

    const fromPt = pts[simState.segmentIndex];
    const toPt = pts[simState.segmentIndex + 1];
    const segMode = fromPt.transport_mode || simState.currentMode || 'SEA';
    const modeChanged = segMode !== simState.currentMode;
    simState.currentMode = segMode;

    if (simState.segmentProgress >= 1) {
        simState.currentLat = toPt.lat;
        simState.currentLng = toPt.lng;
        simState.overallPct = toPt.progress_pct;
        simState.statusText = toPt.stage_status;

        document.getElementById('sim-checkpoint-notice').textContent = `Reached: ${toPt.label}`;

        simState.segmentIndex++;
        simState.segmentProgress = 0;

        if (simState.segmentIndex < pts.length - 1) {
            const nextPt = pts[simState.segmentIndex + 1];
            simState.currentBearing = computeBearing(toPt.lat, toPt.lng, nextPt.lat, nextPt.lng);
            simState.currentMode = toPt.transport_mode || simState.currentMode;
            simState.pauseRemainingMs = toPt.pause_ms || 750;
        } else {
            simState.overallPct = 100;
            simState.statusText = 'DELIVERED';
            simState.playing = false;
            document.getElementById('sim-checkpoint-notice').textContent = `Delivered at ${toPt.label}`;
        }
    } else {
        const t = simState.segmentProgress;
        simState.currentLat = fromPt.lat + (toPt.lat - fromPt.lat) * t;
        simState.currentLng = fromPt.lng + (toPt.lng - fromPt.lng) * t;
        simState.currentBearing = computeBearing(fromPt.lat, fromPt.lng, toPt.lat, toPt.lng);

        const segStartPct = fromPt.progress_pct || 0;
        const segEndPct = toPt.progress_pct || 100;
        simState.overallPct = segStartPct + (segEndPct - segStartPct) * t;

        if (fromPt.stage_status === 'DELAYED' || fromPt.stage_status === 'EXCEPTION') {
            simState.statusText = fromPt.stage_status;
        } else {
            simState.statusText = 'IN_TRANSIT';
        }
        const mInfo = modeMeta[simState.currentMode] || modeMeta.SEA;
        document.getElementById('sim-checkpoint-notice').textContent = modeChanged
            ? `Switched to ${simState.currentMode} (${mInfo.label})`
            : `${simState.currentMode} · En route to ${toPt.label}`;
    }

    // Update dynamic Leaflet marker icon (automatically swaps Ship <-> Truck <-> Plane by segment transport_mode)
    if (simShipMarker) {
        simShipMarker.setLatLng([simState.currentLat, simState.currentLng]);
        simShipMarker.setIcon(buildDynamicVehicleIcon(simState.currentMode, simState.currentBearing, simState.data.scenario.is_delayed));
    }
    if (simTraveledPolyline) {
        const traveled = pts.slice(0, simState.segmentIndex + 1).map(p => [p.lat, p.lng]);
        traveled.push([simState.currentLat, simState.currentLng]);
        simTraveledPolyline.setLatLngs(traveled);
    }

    updateSimulationUI();

    if (simState.playing) {
        simState.rafId = requestAnimationFrame(stepSimulationFrame);
    } else {
        updateSimulationButtons();
    }
}

function updateSimulationButtons() {
    const playBtn = document.getElementById('sim-btn-play');
    const pauseBtn = document.getElementById('sim-btn-pause');
    const resumeBtn = document.getElementById('sim-btn-resume');

    if (playBtn) playBtn.disabled = simState.playing;
    if (pauseBtn) pauseBtn.disabled = !simState.playing;
    if (resumeBtn) resumeBtn.disabled = !simState.paused;
}

function updateSimulationUI() {
    const d = simState.data;
    if (!d) return;

    const pct = Math.min(100, Math.max(0, Math.round(simState.overallPct)));
    const coveredNm = ((d.total_distance_nm || 0) * (pct / 100)).toFixed(1);

    const activeMode = simState.currentMode || d.initial_transport_mode || 'SEA';
    const mInfo = modeMeta[activeMode] || modeMeta.SEA;
    const modeBadgeEl = document.getElementById('sim-info-mode-badge');
    if (modeBadgeEl) {
        modeBadgeEl.textContent = activeMode;
        modeBadgeEl.style.backgroundColor = mInfo.badgeBg;
    }
    const mapModeTextEl = document.getElementById('map-sim-mode-text');
    if (mapModeTextEl) {
        mapModeTextEl.textContent = `${activeMode} · ${mInfo.label}`;
    }

    document.getElementById('sim-progress-pct').textContent = `${pct}%`;
    document.getElementById('sim-progress-bar').style.width = `${pct}%`;
    document.getElementById('sim-info-shipment').textContent = d.shipment.shipment_number;
    document.getElementById('sim-info-vessel').textContent = activeMode === 'SEA' ? d.vessel.name : `${mInfo.label} (${activeMode})`;
    document.getElementById('sim-info-status').textContent = simState.statusText;
    document.getElementById('sim-info-origin').textContent = `${d.shipment.origin.city} (${d.shipment.origin.code})`;
    document.getElementById('sim-info-destination').textContent = `${d.shipment.destination.city} (${d.shipment.destination.code})`;
    document.getElementById('sim-info-position').textContent = `${simState.currentLat.toFixed(4)}, ${simState.currentLng.toFixed(4)}`;
    document.getElementById('sim-info-distance').textContent = `${coveredNm} / ${d.total_distance_nm} nm`;
    document.getElementById('sim-info-eta').textContent = d.scenario.simulated_eta;
    document.getElementById('sim-info-speed').textContent = speedLabels[simState.speed] || `${simState.speed}x`;

    const delayAlert = document.getElementById('sim-delay-alert');
    if (d.scenario.is_delayed) {
        delayAlert.classList.remove('hidden');
        document.getElementById('sim-delay-title').textContent =
            `${d.scenario.label} · +${d.scenario.delay_hours}h (${d.scenario.delay_severity} Severity)`;
        document.getElementById('sim-delay-desc').textContent = d.scenario.delay_reason;
    } else {
        delayAlert.classList.add('hidden');
    }

    renderSimulationTimeline(d.timeline_stages, pct);
}

function renderSimulationTimeline(stages, pct) {
    const container = document.getElementById('sim-timeline-container');
    if (!container || !Array.isArray(stages)) return;

    let activeIdx = 0;
    stages.forEach((st, idx) => {
        if (pct >= st.trigger_pct) {
            activeIdx = idx;
        }
    });

    container.innerHTML = stages.map((st, idx) => {
        const isDone = idx < activeIdx || (pct >= 100 && idx === stages.length - 1);
        const isCurrent = idx === activeIdx && !(pct >= 100 && idx === stages.length - 1);
        const dotClass = st.is_exception || st.status === 'DELAYED' || st.status === 'EXCEPTION'
            ? 'bg-[#C62828]'
            : (isDone || isCurrent ? 'bg-[#153E75]' : 'bg-slate-300');
        const ringClass = isCurrent ? 'ring-4 ring-[#C62828]/25' : '';
        const textOpacity = (isDone || isCurrent) ? 'opacity-100' : 'opacity-50';

        return `
            <div class="relative ${textOpacity} transition-opacity">
                <span class="absolute -left-[25px] top-1 w-3.5 h-3.5 rounded-full border-2 border-white shadow ${dotClass} ${ringClass}"></span>
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold ${st.is_exception || st.status === 'DELAYED' ? 'bg-red-100 text-[#C62828]' : 'bg-[#EAF2FB] text-[#153E75]'}">
                            ${escHtml(st.status)}
                        </span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-200 text-[#153E75] text-[9px] font-extrabold">${escHtml(st.transport_mode || 'SEA')}</span>
                    </div>
                    <span class="text-[10px] text-[#64748B]">${escHtml(st.sim_time)}</span>
                </div>
                <div class="text-xs font-bold text-[#153E75] mt-0.5">${escHtml(st.location)}</div>
                <p class="text-[11px] text-[#64748B]">${escHtml(st.description)}</p>
            </div>
        `;
    }).join('');
}
</script>
@endpush

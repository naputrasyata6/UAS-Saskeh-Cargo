@extends('layouts.app')

@section('title', 'CAVIA — Global Logistics Command Center')

@section('content')
<div class="space-y-8">

    <!-- Top Command Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 pb-2">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#25263A] tracking-tight">
                    Welcome Back, {{ $currentUser->name ?? 'Cantika Putri' }}
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#E3F0F8] text-[#829BB8] border border-[#829BB8]/25">
                    Live Operations
                </span>
            </div>
            <p class="text-sm font-medium text-[#778096] mt-1 flex items-center space-x-1.5">
                <i data-lucide="navigation-2" class="w-4 h-4 text-[#829BB8]"></i>
                <span>Your global logistics command center. Real-time fleet, routes & multi-modal visibility.</span>
            </p>
        </div>

        <!-- Action Buttons Group (Section 5) -->
        <div class="flex flex-wrap items-center gap-3">
            <!-- New Shipment Button -->
            <button onclick="openModal('newShipmentModal')" class="glass-btn-primary px-4 py-2.5 flex items-center space-x-2 text-xs font-semibold">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>New Shipment</span>
            </button>

            <!-- Add Tracking Button -->
            <button onclick="openModal('addTrackingModal')" class="glass-btn px-4 py-2.5 flex items-center space-x-2 text-xs font-semibold text-[#25263A]">
                <i data-lucide="map-pin" class="w-4 h-4 text-[#829BB8]"></i>
                <span>Add Tracking</span>
            </button>

            <!-- View Global Map Button -->
            <a href="#globalMapSection" class="glass-btn px-4 py-2.5 flex items-center space-x-2 text-xs font-semibold text-[#25263A]">
                <i data-lucide="globe" class="w-4 h-4 text-[#A8D5BE]"></i>
                <span>View Global Map</span>
            </a>
        </div>
    </div>

    <!-- 6. GETTING STARTED CARD -->
    <div class="glass-card p-6 sm:p-7 relative overflow-hidden">
        <!-- Soft decorative gradient corner -->
        <div class="absolute -top-12 -right-12 w-48 h-48 bg-gradient-to-bl from-[#A8D5BE]/25 to-transparent rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
            <div>
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#A8D5BE]/25 flex items-center justify-center text-[#3D7858]">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-[#25263A]">Getting Started</h2>
                        <p class="text-xs text-[#778096]">Platform setup & enterprise carrier configuration checklist</p>
                    </div>
                </div>
            </div>

            <!-- Progress Meter -->
            <div class="flex items-center space-x-3 bg-white/50 px-4 py-2 rounded-2xl border border-white/70">
                <span class="text-xs font-semibold text-[#778096]">Setup Progress</span>
                <span id="gettingStartedPctText" class="text-sm font-bold text-[#25263A]">{{ $gettingStartedProgress }}%</span>
                <div class="w-28 sm:w-36 h-2.5 bg-white/70 rounded-full overflow-hidden border border-white/60">
                    <div id="gettingStartedProgressBar" class="h-full bg-gradient-to-r from-[#A8D5BE] to-[#80C29F] rounded-full transition-all duration-500" style="width: {{ $gettingStartedProgress }}%;"></div>
                </div>
            </div>
        </div>

        <!-- Checklist Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 pt-2">
            @foreach($checklistItems as $item)
            <div onclick="toggleChecklist('{{ $item->key }}')" 
                 class="group cursor-pointer p-4 rounded-2xl border transition-all duration-300 {{ $item->is_completed ? 'bg-white/65 border-[#A8D5BE]/60 shadow-xs' : 'bg-white/35 border-white/60 hover:bg-white/55' }} flex items-start space-x-3"
                 id="checkItem-{{ $item->key }}">
                <div class="mt-0.5">
                    <div class="w-5 h-5 rounded-lg border flex items-center justify-center transition-all duration-300 {{ $item->is_completed ? 'bg-[#A8D5BE] border-[#A8D5BE] text-white shadow-xs' : 'border-[#778096]/40 bg-white/60 text-transparent' }}" id="checkIcon-{{ $item->key }}">
                        <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-[#25263A] group-hover:text-[#829BB8] transition-colors leading-snug">
                        {{ $item->title }}
                    </p>
                    <p class="text-[11px] text-[#778096] mt-0.5 truncate">
                        {{ $item->value }}
                    </p>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- MIDDLE SECTION: Shipments in Motion & Global Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- 7. SHIPMENTS IN MOTION CARD (Col 1-4) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Large Primary Stat Card -->
            <div class="glass-card p-6 sm:p-7 relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-[#829BB8]/20 flex items-center justify-center text-[#829BB8]">
                            <i data-lucide="truck" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#778096]">Logistics Flow</span>
                            <h2 class="text-lg font-bold text-[#25263A] leading-tight">Shipments in Motion</h2>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#A8D5BE]/30 text-[#336C4E] border border-[#A8D5BE]/50">
                        {{ $shipmentsChange }}
                    </span>
                </div>

                <!-- Big Numbers -->
                <div class="mt-6 pt-2">
                    <div class="flex items-baseline space-x-3">
                        <span class="font-display font-extrabold text-5xl text-[#25263A] tracking-tight">
                            {{ $totalShipments }}
                        </span>
                        <span class="text-xs font-medium text-[#778096]">Total shipments registered</span>
                    </div>

                    <!-- In-transit highlights badge -->
                    <div class="mt-4 p-3.5 rounded-2xl bg-[#E3F0F8]/70 border border-white/80 flex items-center justify-between">
                        <div class="flex items-center space-x-2.5">
                            <span class="relative flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#829BB8] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-[#829BB8]"></span>
                            </span>
                            <span class="text-xs font-semibold text-[#25263A]">Active Transits in Motion</span>
                        </div>
                        <span class="text-sm font-bold text-[#829BB8]">{{ $inMotionCount }} Active</span>
                    </div>
                </div>

                <!-- Transport Mode Mini Breakdown -->
                <div class="mt-6 space-y-2.5 pt-4 border-t border-white/50">
                    <div class="flex items-center justify-between text-xs text-[#778096]">
                        <span>Ocean Freight Transits</span>
                        <span class="font-semibold text-[#25263A]">{{ $activeShipments->where('transport_mode', 'Sea Freight')->count() }} vessels</span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-[#778096]">
                        <span>Air Freight Cargo</span>
                        <span class="font-semibold text-[#25263A]">{{ $activeShipments->where('transport_mode', 'Air Freight')->count() }} flights</span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-[#778096]">
                        <span>Multimodal & Road</span>
                        <span class="font-semibold text-[#25263A]">{{ $activeShipments->whereIn('transport_mode', ['Land Transport', 'Multimodal'])->count() }} corridors</span>
                    </div>
                </div>
            </div>

            <!-- 9. OPERATIONS PULSE CARD (Adapted from Regulatory Pulse) -->
            <div id="operationsPulseSection" class="glass-card p-6 sm:p-7 relative overflow-hidden">
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-[#F1DCEB]/50 flex items-center justify-center text-[#A66D98]">
                            <i data-lucide="activity" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#778096]">Fleet Health</span>
                            <h2 class="text-lg font-bold text-[#25263A] leading-tight">Operations Pulse</h2>
                        </div>
                    </div>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#A8D5BE] ring-4 ring-[#A8D5BE]/25"></span>
                </div>

                <!-- Pulse Metrics List -->
                <div class="space-y-4">
                    <!-- Metric 1: On-Time Delivery Rate -->
                    <div class="p-3.5 rounded-2xl bg-white/40 border border-white/60">
                        <div class="flex items-center justify-between text-xs mb-2">
                            <span class="font-semibold text-[#25263A] flex items-center space-x-1.5">
                                <i data-lucide="clock" class="w-3.5 h-3.5 text-[#829BB8]"></i>
                                <span>On-Time Delivery Rate</span>
                            </span>
                            <span class="font-bold text-xs text-[#3D7858] px-2 py-0.5 rounded-full bg-[#A8D5BE]/25">
                                {{ $onTimeRate }}%
                            </span>
                        </div>
                        <div class="w-full h-2 bg-white/70 rounded-full overflow-hidden border border-white/60">
                            <div class="h-full bg-gradient-to-r from-[#829BB8] to-[#A8D5BE] rounded-full" style="width: {{ $onTimeRate }}%;"></div>
                        </div>
                    </div>

                    <!-- Metric 2: Active Shipments -->
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-white/40 border border-white/60 text-xs">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-7 h-7 rounded-xl bg-[#E3F0F8] flex items-center justify-center text-[#829BB8]">
                                <i data-lucide="plane-takeoff" class="w-3.5 h-3.5"></i>
                            </div>
                            <span class="font-semibold text-[#25263A]">Active Shipments</span>
                        </div>
                        <span class="font-bold text-sm text-[#829BB8]">{{ $inMotionCount }}</span>
                    </div>

                    <!-- Metric 3: Delayed Shipments -->
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-white/40 border border-white/60 text-xs">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-7 h-7 rounded-xl bg-[#F2C9A7]/30 flex items-center justify-center text-[#B56728]">
                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                            </div>
                            <span class="font-semibold text-[#25263A]">Delayed Shipments</span>
                        </div>
                        <span class="font-bold text-xs px-2.5 py-1 rounded-full bg-[#F2C9A7]/40 text-[#9B531C] border border-[#F2C9A7]/60">
                            {{ $delayedCount }} Attention
                        </span>
                    </div>

                    <!-- Metric 4: Open Exceptions -->
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-white/40 border border-white/60 text-xs">
                        <div class="flex items-center space-x-2.5">
                            <div class="w-7 h-7 rounded-xl bg-[#F1DCEB] flex items-center justify-center text-[#A64B74]">
                                <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                            </div>
                            <span class="font-semibold text-[#25263A]">Open Exceptions</span>
                        </div>
                        <span class="font-bold text-xs px-2.5 py-1 rounded-full {{ $openExceptionsCount > 0 ? 'bg-[#F1DCEB] text-[#9A3864] border border-[#E4ABC8]' : 'bg-[#A8D5BE]/30 text-[#336C4E]' }}">
                            {{ $openExceptionsCount }} Urgent
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <!-- 8. GLOBAL LOGISTICS OVERVIEW MAP (Col 5-12) -->
        <div id="globalMapSection" class="lg:col-span-8 space-y-6">
            <div id="globalMapCard" class="glass-card p-6 sm:p-7 relative transition-all duration-300">
                <!-- Header with Title, Telemetry Badges, and Base Layer Selector -->
                <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 rounded-2xl bg-[#E3F0F8] flex items-center justify-center text-[#829BB8] shadow-xs">
                            <i data-lucide="globe-2" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <h2 class="text-lg font-bold text-[#25263A] leading-tight">Global Logistics Command Map</h2>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#A8D5BE]/30 text-[#2D6647] border border-[#A8D5BE]/50 hidden sm:inline-flex items-center space-x-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#3D7858] animate-pulse"></span>
                                    <span>Real-Time GIS</span>
                                </span>
                            </div>
                            <p class="text-xs text-[#778096] mt-0.5">Interactive multi-modal fleet tracking, geodesic maritime lanes & live weather</p>
                        </div>
                    </div>

                    <!-- Map Actions & Layer Switcher -->
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Base Map Style Selector (Google Maps as primary default) -->
                        <div class="flex items-center bg-white/60 p-1 rounded-xl border border-white/80 text-xs shadow-2xs">
                            <button onclick="switchBaseMap('google')" id="btnLayerGoogle" class="layer-btn px-2.5 py-1 rounded-lg font-bold bg-white text-[#25263A] shadow-xs transition" title="Google Maps (Standar)">
                                🗺️ Google Maps
                            </button>
                            <button onclick="switchBaseMap('googleSatellite')" id="btnLayerGoogleSatellite" class="layer-btn px-2.5 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A] transition" title="Google Maps Satellite Hybrid">
                                🛰️ Satelit
                            </button>
                            <button onclick="switchBaseMap('googleTerrain')" id="btnLayerGoogleTerrain" class="layer-btn px-2.5 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A] transition" title="Google Maps Medan / Relief">
                                🏔️ Terrain
                            </button>
                            <button onclick="switchBaseMap('dark')" id="btnLayerDark" class="layer-btn px-2.5 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A] transition" title="Cyber Night Mode">
                                🌌 Dark Mode
                            </button>
                            <button onclick="switchBaseMap('voyager')" id="btnLayerVoyager" class="layer-btn px-2.5 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A] transition" title="Pastel Voyager Mode">
                                📍 Voyager
                            </button>
                        </div>

                        <!-- Reset & Fit Buttons -->
                        <div class="flex items-center space-x-1.5">
                            <button onclick="fitAllRoutes()" class="px-3 py-1.5 rounded-xl bg-white/70 hover:bg-white text-[#25263A] font-semibold text-xs border border-white shadow-xs transition flex items-center space-x-1" title="Fit all visible routes in frame">
                                <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-[#829BB8]"></i>
                                <span class="hidden sm:inline">Fit All</span>
                            </button>
                            <button onclick="resetMapView()" class="px-3 py-1.5 rounded-xl bg-white/70 hover:bg-white text-[#25263A] font-semibold text-xs border border-white shadow-xs transition flex items-center space-x-1" title="Reset view to Indonesia & International Waters">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 text-[#778096]"></i>
                                <span class="hidden sm:inline">Reset</span>
                            </button>
                            <button onclick="toggleMapFullscreen()" id="btnMapFullscreen" class="px-3 py-1.5 rounded-xl bg-[#829BB8]/20 hover:bg-[#829BB8]/30 text-[#25263A] font-semibold text-xs border border-white/80 shadow-xs transition flex items-center space-x-1" title="Toggle Fullscreen / Expanded View">
                                <i data-lucide="expand" class="w-3.5 h-3.5 text-[#829BB8]"></i>
                                <span id="textMapExpand" class="hidden sm:inline">Expand</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Filter Toolbar: Jalur Darat, Jalur Laut & Jump-to-Shipment -->
                <div class="space-y-2.5 pb-3.5 mb-3 border-b border-white/50 text-xs">
                    <!-- Mode Pills: Jalur Darat, Jalur Laut, Jalur Udara -->
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-bold text-[#778096] uppercase tracking-wider mr-1">Jalur Armada:</span>
                            <button onclick="filterMapMode('ALL')" class="map-mode-pill px-3 py-1 rounded-xl font-bold bg-[#25263A] text-white shadow-xs transition" data-mode="ALL">
                                Semua Jalur
                            </button>
                            <button onclick="filterMapMode('Sea Freight')" class="map-mode-pill px-3 py-1 rounded-xl font-semibold bg-white/60 text-[#0284C7] hover:bg-white transition flex items-center space-x-1.5 border border-white/70" data-mode="Sea Freight">
                                <span>🚢 Jalur Laut (Sea Freight)</span>
                            </button>
                            <button onclick="filterMapMode('Land Transport')" class="map-mode-pill px-3 py-1 rounded-xl font-semibold bg-white/60 text-[#D97706] hover:bg-white transition flex items-center space-x-1.5 border border-white/70" data-mode="Land Transport">
                                <span>🚚 Jalur Darat (Land Haulage)</span>
                            </button>
                            <button onclick="filterMapMode('Air Freight')" class="map-mode-pill px-3 py-1 rounded-xl font-semibold bg-white/60 text-[#7C3AED] hover:bg-white transition flex items-center space-x-1.5 border border-white/70" data-mode="Air Freight">
                                <span>✈️ Jalur Udara (Air Freight)</span>
                            </button>
                            <button onclick="filterMapMode('Multimodal')" class="map-mode-pill px-3 py-1 rounded-xl font-semibold bg-white/60 text-[#DB2777] hover:bg-white transition flex items-center space-x-1.5 border border-white/70" data-mode="Multimodal">
                                <span>🌐 Multimodal</span>
                            </button>
                        </div>

                        <!-- Quick Jump to Shipment -->
                        <div class="flex items-center space-x-2">
                            <select id="mapShipmentJump" onchange="if(this.value) locateShipmentOnMap(this.value)" class="px-2.5 py-1.5 rounded-xl bg-white/70 border border-white/80 text-[11px] font-semibold text-[#25263A] focus:outline-none shadow-2xs max-w-[170px] sm:max-w-[210px]">
                                <option value="">🎯 Locate Shipment...</option>
                                @foreach($mapRoutes as $mr)
                                <option value="{{ $mr['id'] }}">
                                    {{ $mr['transport_mode'] == 'Land Transport' ? '🚚' : ($mr['transport_mode'] == 'Sea Freight' ? '🚢' : '✈️') }} {{ $mr['number'] }} ({{ $mr['origin']['city'] }} → {{ $mr['destination']['city'] }})
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Status Filter Pills -->
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="text-[11px] font-bold text-[#778096] uppercase tracking-wider mr-1">Status:</span>
                        <button onclick="filterMapStatus('ALL')" class="map-status-pill px-2.5 py-0.5 rounded-lg font-bold bg-[#25263A] text-white shadow-xs transition text-[11px]" data-status="ALL">
                            All ({{ count($mapRoutes) }})
                        </button>
                        <button onclick="filterMapStatus('IN_TRANSIT')" class="map-status-pill px-2.5 py-0.5 rounded-lg font-medium bg-white/60 text-[#778096] hover:bg-white hover:text-[#25263A] transition text-[11px] flex items-center space-x-1" data-status="IN_TRANSIT">
                            <span class="w-2 h-2 rounded-full bg-[#3B82F6]"></span>
                            <span>In Transit</span>
                        </button>
                        <button onclick="filterMapStatus('DELAYED')" class="map-status-pill px-2.5 py-0.5 rounded-lg font-medium bg-white/60 text-[#778096] hover:bg-white hover:text-[#25263A] transition text-[11px] flex items-center space-x-1" data-status="DELAYED">
                            <span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span>
                            <span>Delayed</span>
                        </button>
                        <button onclick="filterMapStatus('EXCEPTION')" class="map-status-pill px-2.5 py-0.5 rounded-lg font-medium bg-white/60 text-[#778096] hover:bg-white hover:text-[#25263A] transition text-[11px] flex items-center space-x-1" data-status="EXCEPTION">
                            <span class="w-2 h-2 rounded-full bg-[#EF4444]"></span>
                            <span>Exception</span>
                        </button>
                        <button onclick="filterMapStatus('DELIVERED')" class="map-status-pill px-2.5 py-0.5 rounded-lg font-medium bg-white/60 text-[#778096] hover:bg-white hover:text-[#25263A] transition text-[11px] flex items-center space-x-1" data-status="DELIVERED">
                            <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                            <span>Delivered</span>
                        </button>
                    </div>
                </div>

                <!-- Leaflet Interactive Map Container -->
                <div class="map-inner-container relative w-full h-[520px] rounded-[22px] overflow-hidden border border-white/80 shadow-inner" style="min-height: 520px; height: 520px; width: 100%;">
                    <div id="caviaGlobalMap" style="min-height: 520px; height: 520px; width: 100%; position: relative; z-index: 1;"></div>

                    <!-- Floating Exit Fullscreen Button (Shown only when expanded) -->
                    <div id="mapExitFullscreenBar" class="hidden absolute top-4 left-1/2 transform -translate-x-1/2 z-[600]">
                        <button onclick="toggleMapFullscreen()" class="glass-card px-4 py-2 bg-white/95 text-[#25263A] font-bold text-xs border border-white shadow-xl flex items-center space-x-2 hover:bg-white">
                            <i data-lucide="minimize-2" class="w-4 h-4 text-[#829BB8]"></i>
                            <span>Exit Fullscreen Mode</span>
                        </button>
                    </div>

                    <!-- Floating Glass Legend Overlay (Left Bottom) -->
                    <div class="absolute bottom-4 left-4 z-[500] glass-card px-4 py-3 border border-white/90 text-[11px] space-y-2 pointer-events-auto max-w-xs hidden md:block shadow-lg">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-[#25263A] text-xs flex items-center space-x-1">
                                <i data-lucide="layers" class="w-3.5 h-3.5 text-[#829BB8]"></i>
                                <span>Active GIS Telemetry</span>
                            </span>
                            <span id="mapVisibleCount" class="px-1.5 py-0.5 rounded-md bg-[#829BB8]/20 text-[#25263A] font-bold text-[10px]">
                                {{ count($mapRoutes) }} active
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[#778096] pt-1 border-t border-slate-100">
                            <div class="flex items-center space-x-1.5">
                                <span class="w-3 h-1 bg-[#3B82F6] rounded-full"></span>
                                <span>Normal Transit</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-3 h-1 bg-[#F59E0B] rounded-full"></span>
                                <span>Delayed Route</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-2.5 h-2.5 rounded-md bg-[#10B981] border border-white"></span>
                                <span>Origin Hub</span>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span class="w-2.5 h-2.5 rounded-md bg-[#6366F1] border border-white"></span>
                                <span>Destination</span>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1.5 text-[10px] text-[#829BB8] font-medium pt-0.5">
                            <span class="w-2 h-2 rounded-full bg-[#EF4444] animate-ping"></span>
                            <span>Flashing Beacon = Vessel / Exception</span>
                        </div>
                    </div>

                    <!-- Floating Live Weather Telemetry Pill (Right Bottom) -->
                    <div id="mapWeatherHUD" class="absolute bottom-4 right-4 z-[500] glass-card px-3.5 py-2 border border-white/90 text-[11px] pointer-events-auto hidden sm:flex items-center space-x-2 shadow-lg">
                        <i data-lucide="cloud-sun" class="w-4 h-4 text-amber-500"></i>
                        <div>
                            <span class="text-[10px] text-[#778096] block leading-none">Global Corridor Weather</span>
                            <span id="mapWeatherHUDText" class="font-bold text-[#25263A] text-xs">Live Telemetry Active</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- 10. ANALYTICS CARDS (4 Horizontal Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        
        <!-- CARD 1: Packages Moved -->
        <div class="glass-card p-5 relative overflow-hidden flex flex-col justify-between h-44">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#778096] uppercase tracking-wider">Packages Moved</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#A8D5BE]/30 text-[#336C4E]">
                        {{ $packagesChange }}
                    </span>
                </div>
                <div class="mt-2.5 flex items-baseline space-x-2">
                    <span class="font-display font-extrabold text-3xl text-[#25263A] tracking-tight">
                        {{ number_format($totalPackages) }}
                    </span>
                    <span class="text-xs text-[#778096]">Units</span>
                </div>
            </div>
            <!-- Mini Bar Chart Container -->
            <div class="h-14 w-full mt-2">
                <canvas id="miniBarPackages"></canvas>
            </div>
        </div>

        <!-- CARD 2: Freight Cost -->
        <div class="glass-card p-5 relative overflow-hidden flex flex-col justify-between h-44">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#778096] uppercase tracking-wider">Freight Cost</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#A8D5BE]/30 text-[#336C4E]">
                        {{ $costChange }}
                    </span>
                </div>
                <div class="mt-2.5 flex items-baseline space-x-2">
                    <span class="font-display font-extrabold text-3xl text-[#25263A] tracking-tight">
                        ${{ number_format($totalFreightCost, 0) }}
                    </span>
                    <span class="text-xs text-[#778096]">USD</span>
                </div>
            </div>
            <!-- Mini Bar Chart Container -->
            <div class="h-14 w-full mt-2">
                <canvas id="miniBarCost"></canvas>
            </div>
        </div>

        <!-- CARD 3: On-Time Delivery -->
        <div class="glass-card p-5 relative overflow-hidden flex flex-col justify-between h-44">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#778096] uppercase tracking-wider">On-Time Delivery</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#A8D5BE]/30 text-[#336C4E]">
                        +1.6%
                    </span>
                </div>
                <div class="mt-2.5 flex items-baseline space-x-2">
                    <span class="font-display font-extrabold text-3xl text-[#25263A] tracking-tight">
                        {{ $onTimeRate }}%
                    </span>
                    <span class="text-xs text-[#778096]">Accuracy</span>
                </div>
            </div>
            <!-- Mini Sparkline Area Chart -->
            <div class="h-14 w-full mt-2">
                <canvas id="miniLineOnTime"></canvas>
            </div>
        </div>

        <!-- CARD 4: Average Transit Time -->
        <div class="glass-card p-5 relative overflow-hidden flex flex-col justify-between h-44">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#778096] uppercase tracking-wider">Average Transit Time</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#829BB8]/20 text-[#436486]">
                        {{ $transitChange }}
                    </span>
                </div>
                <div class="mt-2.5 flex items-baseline space-x-2">
                    <span class="font-display font-extrabold text-3xl text-[#25263A] tracking-tight">
                        {{ $avgTransitDays }}
                    </span>
                    <span class="text-xs text-[#778096]">Days global avg</span>
                </div>
            </div>
            <!-- Mini Sparkline Area Chart -->
            <div class="h-14 w-full mt-2">
                <canvas id="miniLineTransit"></canvas>
            </div>
        </div>

    </div>

    <!-- 11. COST FORECAST (Large Card) -->
    <div class="glass-card p-6 sm:p-8 relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 pb-6 border-b border-white/50">
            <div>
                <div class="flex items-center space-x-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-[#C9B8D9]/40 flex items-center justify-center text-[#6A4D80]">
                        <i data-lucide="trending-up" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#778096]">Predictive Financials</span>
                        <h2 class="text-xl font-bold text-[#25263A] leading-tight">30-Day Cost Forecast</h2>
                    </div>
                </div>
                <p class="text-xs text-[#778096] mt-1">Projected logistics expenditure across multi-carrier contractual schedules</p>
            </div>

            <!-- Forecast Headline Figures -->
            <div class="flex items-center space-x-6">
                <div>
                    <span class="text-xs text-[#778096] block">Estimated Shipping Cost</span>
                    <div class="flex items-baseline space-x-2 mt-0.5">
                        <span class="font-display font-extrabold text-2xl sm:text-3xl text-[#25263A]">
                            ${{ number_format($estimatedCost, 0) }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-[#A8D5BE]/30 text-[#336C4E]">
                            {{ $costForecastChange }}
                        </span>
                    </div>
                </div>
                <div class="hidden sm:block h-10 w-px bg-white/70"></div>
                <div class="hidden sm:block">
                    <span class="text-xs text-[#778096] block">Confidence Rating</span>
                    <span class="text-sm font-bold text-[#829BB8] mt-0.5 block">96.4% Deterministic</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mt-6 items-center">
            <!-- Chart.js Forecast Line/Area Chart (Col 1-8) -->
            <div class="lg:col-span-8">
                <div class="h-64 sm:h-72 w-full">
                    <canvas id="costForecastChart"></canvas>
                </div>
            </div>

            <!-- Category Breakdown Bars (Col 9-12) -->
            <div class="lg:col-span-4 space-y-4 p-5 rounded-2xl bg-white/35 border border-white/60">
                <h3 class="text-xs font-bold text-[#25263A] uppercase tracking-wider pb-1 border-b border-white/40">
                    Category Breakdown
                </h3>

                @foreach($costBreakdown as $key => $cat)
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-[#25263A] flex items-center space-x-2">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $cat['color'] }};"></span>
                            <span>{{ $cat['name'] }}</span>
                        </span>
                        <div class="space-x-1.5">
                            <span class="font-bold text-[#25263A]">${{ number_format($cat['amount'], 0) }}</span>
                            <span class="text-[#778096] text-[11px]">({{ $cat['pct'] }}%)</span>
                        </div>
                    </div>
                    <!-- Progress Bar -->
                    <div class="w-full h-2 bg-white/70 rounded-full overflow-hidden border border-white/60">
                        <div class="h-full rounded-full transition-all duration-700" style="width: {{ $cat['pct'] }}%; background-color: {{ $cat['color'] }};"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 12. ACTIVE SHIPMENTS TABLE CARD -->
    <div id="activeShipmentsTable" class="glass-card p-6 sm:p-8 relative">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-white/50">
            <div>
                <div class="flex items-center space-x-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-[#E3F0F8] flex items-center justify-center text-[#829BB8]">
                        <i data-lucide="layers" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#778096]">Consignment Manifest</span>
                        <h2 class="text-xl font-bold text-[#25263A] leading-tight">Active Shipments</h2>
                    </div>
                </div>
            </div>

            <!-- Table Filter & Search Controls -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Search Box -->
                <div class="relative">
                    <input type="text" id="shipmentSearchInput" placeholder="Search number, carrier, city..." 
                           class="w-56 sm:w-64 pl-9 pr-3 py-2 rounded-xl text-xs bg-white/60 border border-white/80 placeholder-[#778096] text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/40 shadow-xs">
                    <i data-lucide="search" class="w-4 h-4 text-[#778096] absolute left-3 top-2.5"></i>
                </div>

                <!-- Status Filter Pills -->
                <div class="flex items-center bg-white/40 p-1 rounded-xl border border-white/60 text-xs">
                    <button onclick="filterTable('ALL')" class="filter-tab px-3 py-1 rounded-lg font-semibold bg-white text-[#25263A] shadow-xs" data-status="ALL">All</button>
                    <button onclick="filterTable('IN_TRANSIT')" class="filter-tab px-3 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A]" data-status="IN_TRANSIT">In Transit</button>
                    <button onclick="filterTable('DELIVERED')" class="filter-tab px-3 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A]" data-status="DELIVERED">Delivered</button>
                    <button onclick="filterTable('DELAYED')" class="filter-tab px-3 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A]" data-status="DELAYED">Delayed</button>
                    <button onclick="filterTable('EXCEPTION')" class="filter-tab px-3 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A]" data-status="EXCEPTION">Exceptions</button>
                </div>
            </div>
        </div>

        <!-- Table Responsive Wrapper -->
        <div class="overflow-x-auto mt-4">
            <table class="w-full text-left border-collapse" id="shipmentDataTable">
                <thead>
                    <tr class="border-b border-white/50 text-[11px] font-bold uppercase tracking-wider text-[#778096]">
                        <th class="py-3 px-4">Shipment Number</th>
                        <th class="py-3 px-4">Origin</th>
                        <th class="py-3 px-4">Destination</th>
                        <th class="py-3 px-4">Carrier</th>
                        <th class="py-3 px-4">ETA</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/40 text-xs font-medium">
                    @forelse($activeShipments as $shipment)
                    <tr class="shipment-row hover:bg-white/40 transition-colors duration-150" data-status="{{ $shipment->current_status }}">
                        <!-- Number -->
                        <td class="py-3.5 px-4 font-bold text-[#25263A]">
                            <div class="flex items-center space-x-2">
                                <span class="w-2 h-2 rounded-full {{ $shipment->current_status === 'DELIVERED' ? 'bg-[#A8D5BE]' : ($shipment->current_status === 'DELAYED' ? 'bg-[#F2C9A7]' : ($shipment->current_status === 'EXCEPTION' ? 'bg-[#F1DCEB]' : 'bg-[#829BB8]')) }}"></span>
                                <span>{{ $shipment->shipment_number }}</span>
                            </div>
                            <span class="text-[10px] text-[#778096] font-normal block pl-4">{{ $shipment->cargo_type }}</span>
                        </td>

                        <!-- Origin -->
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-[#25263A] block">{{ $shipment->origin->city ?? 'Origin' }}</span>
                            <span class="text-[10px] text-[#778096]">{{ $shipment->origin->country ?? '' }} ({{ $shipment->origin->code }})</span>
                        </td>

                        <!-- Destination -->
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-[#25263A] block">{{ $shipment->destination->city ?? 'Destination' }}</span>
                            <span class="text-[10px] text-[#778096]">{{ $shipment->destination->country ?? '' }} ({{ $shipment->destination->code }})</span>
                        </td>

                        <!-- Carrier -->
                        <td class="py-3.5 px-4">
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded-lg bg-white/70 border border-white text-[10px] font-bold text-[#829BB8]">
                                    {{ $shipment->carrier->code ?? 'EXP' }}
                                </span>
                                <div>
                                    <span class="block font-semibold text-[#25263A]">{{ $shipment->carrier->name ?? 'Carrier' }}</span>
                                    <span class="text-[10px] text-[#778096]">{{ $shipment->transport_mode }}</span>
                                </div>
                            </div>
                        </td>

                        <!-- ETA -->
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-[#25263A] block">
                                {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('M d, Y') : 'N/A' }}
                            </span>
                            <span class="text-[10px] text-[#778096]">
                                {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('H:i T') : '' }}
                            </span>
                        </td>

                        <!-- Status Badge (Pastel Palette Section 12) -->
                        <td class="py-3.5 px-4">
                            @if($shipment->current_status === 'DELIVERED')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#A8D5BE]/35 text-[#2E6847] border border-[#A8D5BE]/60 shadow-xs">
                                    <i data-lucide="check" class="w-3 h-3 mr-1.5 stroke-[3]"></i>
                                    Delivered
                                </span>
                            @elseif($shipment->current_status === 'DELAYED')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#F2C9A7]/45 text-[#914F19] border border-[#F2C9A7]/70 shadow-xs">
                                    <i data-lucide="clock" class="w-3 h-3 mr-1.5"></i>
                                    Delayed (+{{ $shipment->delay_hours }}h)
                                </span>
                            @elseif($shipment->current_status === 'EXCEPTION')
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#F1DCEB] text-[#9A3864] border border-[#E3ADC7] shadow-xs">
                                    <i data-lucide="alert-circle" class="w-3 h-3 mr-1.5"></i>
                                    Exception
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#E3F0F8] text-[#456A8F] border border-[#829BB8]/40 shadow-xs">
                                    <i data-lucide="navigation" class="w-3 h-3 mr-1.5"></i>
                                    In Transit
                                </span>
                            @endif
                        </td>

                        <!-- Action Button -->
                        <td class="py-3.5 px-4 text-right">
                            <div class="flex items-center justify-end space-x-1.5">
                                <button onclick="locateShipmentOnMap({{ $shipment->id }})" class="glass-btn px-2.5 py-1.5 text-xs font-semibold text-[#829BB8] hover:text-[#25263A] inline-flex items-center space-x-1" title="Locate Vessel on Map">
                                    <i data-lucide="crosshair" class="w-3.5 h-3.5 text-[#829BB8]"></i>
                                    <span class="hidden sm:inline">Locate</span>
                                </button>
                                <button onclick="viewShipmentDetails({{ $shipment->id }})" class="glass-btn px-3 py-1.5 text-xs font-semibold text-[#829BB8] hover:text-[#25263A] inline-flex items-center space-x-1" title="View Full Details & Map">
                                    <span>Details</span>
                                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-[#778096]">
                            No shipments found matching criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ========================================== -->
<!-- MODAL 1: NEW SHIPMENT (Interactive Form) -->
<!-- ========================================== -->
<div id="newShipmentModal" class="fixed inset-0 z-50 hidden bg-[#25263A]/40 backdrop-blur-md flex items-center justify-center p-4 overflow-y-auto">
    <div class="glass-card max-w-2xl w-full p-6 sm:p-8 bg-white/80 border border-white shadow-2xl relative my-8">
        <div class="flex items-center justify-between pb-4 border-b border-white/60">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-[#829BB8]/20 flex items-center justify-center text-[#829BB8]">
                    <i data-lucide="box" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-[#25263A]">Book New Consignment</h3>
                    <p class="text-xs text-[#778096]">Initiate international shipment manifest into CAVIA system</p>
                </div>
            </div>
            <button onclick="closeModal('newShipmentModal')" class="w-8 h-8 rounded-xl bg-white/70 hover:bg-white text-[#778096] flex items-center justify-center">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('shipments.store') }}" class="mt-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Customer Client -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Customer / Consignee</label>
                    <select name="customer_id" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                        @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->company_name ?? 'Client' }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Carrier -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Carrier Network</label>
                    <select name="carrier_id" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                        @foreach($carriers as $car)
                        <option value="{{ $car->id }}">{{ $car->name }} ({{ $car->type }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Origin -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Origin Port / Terminal</label>
                    <select name="origin_id" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Destination -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Destination Port / Hub</label>
                    <select name="destination_id" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                        @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ $loop->index == 1 ? 'selected' : '' }}>{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Cargo Type -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Cargo Description</label>
                    <input type="text" name="cargo_type" value="High Precision Electronics" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                </div>

                <!-- Transport Mode -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Transport Mode</label>
                    <select name="transport_mode" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                        <option value="Land Transport">🚚 Land Transport (Jalur Darat - Truk / Haulage)</option>
                        <option value="Sea Freight" selected>🚢 Sea Freight (Jalur Laut - Kapal Kargo)</option>
                        <option value="Air Freight">✈️ Air Freight (Jalur Udara - Pesawat)</option>
                        <option value="Multimodal">🌐 Multimodal (Kombinasi Darat & Laut)</option>
                    </select>
                </div>

                <!-- Total Packages -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Package Count (Cartons/Pallets)</label>
                    <input type="number" name="total_packages" value="450" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                </div>

                <!-- Total Weight -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Gross Weight (kg)</label>
                    <input type="number" step="0.1" name="total_weight" value="6200" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                </div>

                <!-- Freight Cost -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Agreed Shipping Cost (USD)</label>
                    <input type="number" step="0.1" name="shipping_cost" value="12500" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                </div>

                <!-- Expected Departure -->
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Expected Departure</label>
                    <input type="datetime-local" name="expected_departure" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                </div>

                <!-- Expected Arrival -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Expected Arrival (ETA)</label>
                    <input type="datetime-local" name="expected_arrival" value="{{ now()->addDays(7)->format('Y-m-d\TH:i') }}" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50">
                </div>

                <!-- Special Instructions -->
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Special Handling Instructions</label>
                    <textarea name="special_instructions" rows="2" class="w-full text-xs px-3 py-2 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none focus:ring-2 focus:ring-[#829BB8]/50" placeholder="e.g. Fragile optical devices, maintain dry seal..."></textarea>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-white/50">
                <button type="button" onclick="closeModal('newShipmentModal')" class="px-4 py-2 rounded-xl text-xs font-semibold text-[#778096] hover:bg-white/50">Cancel</button>
                <button type="submit" class="glass-btn-primary px-5 py-2.5 text-xs font-bold shadow-md">Confirm Booking</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 2: ADD TRACKING MILESTONE -->
<!-- ========================================== -->
<div id="addTrackingModal" class="fixed inset-0 z-50 hidden bg-[#25263A]/40 backdrop-blur-md flex items-center justify-center p-4 overflow-y-auto">
    <div class="glass-card max-w-lg w-full p-6 sm:p-7 bg-white/80 border border-white shadow-2xl relative my-8">
        <div class="flex items-center justify-between pb-4 border-b border-white/60">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-[#A8D5BE]/30 flex items-center justify-center text-[#3D7858]">
                    <i data-lucide="navigation" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-[#25263A]">Log Tracking Event</h3>
                    <p class="text-xs text-[#778096]">Record live checkpoint or waypoint milestone</p>
                </div>
            </div>
            <button onclick="closeModal('addTrackingModal')" class="w-8 h-8 rounded-xl bg-white/70 hover:bg-white text-[#778096] flex items-center justify-center">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('shipments.tracking') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#25263A] mb-1">Target Shipment</label>
                <select name="shipment_id" id="trackingShipmentSelect" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none">
                    @foreach($activeShipments as $s)
                    <option value="{{ $s->id }}">{{ $s->shipment_number }} — {{ $s->origin->city }} to {{ $s->destination->city }} ({{ $s->carrier->name }})</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-1.5 mt-1.5 text-[11px]">
                    <span class="text-[#778096]">Quick Coords:</span>
                    <button type="button" onclick="quickFillTrackingCoords('origin')" class="px-2 py-0.5 rounded-lg bg-white/70 hover:bg-white text-[#829BB8] border border-white/90 font-semibold shadow-2xs">Origin</button>
                    <button type="button" onclick="quickFillTrackingCoords('midpoint')" class="px-2 py-0.5 rounded-lg bg-white/70 hover:bg-white text-[#829BB8] border border-white/90 font-semibold shadow-2xs">Midpoint</button>
                    <button type="button" onclick="quickFillTrackingCoords('destination')" class="px-2 py-0.5 rounded-lg bg-white/70 hover:bg-white text-[#829BB8] border border-white/90 font-semibold shadow-2xs">Destination</button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#25263A] mb-1">Event Status Code</label>
                <select name="status" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none">
                    <option value="IN_TRANSIT">IN_TRANSIT — Cruising / En Route</option>
                    <option value="PICKED_UP">PICKED_UP — Dispatched from Yard</option>
                    <option value="CUSTOMS_CLEARED">CUSTOMS_CLEARED — Cleared Inspection</option>
                    <option value="OUT_FOR_DELIVERY">OUT_FOR_DELIVERY — Final Mile Courier</option>
                    <option value="DELIVERED">DELIVERED — Consignee Signed (POD)</option>
                    <option value="DELAYED">DELAYED — Weather / Corridor Stoppage</option>
                    <option value="EXCEPTION">EXCEPTION — Customs or Cargo Hold</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#25263A] mb-1">Checkpoint Location Name</label>
                <input type="text" name="location_name" placeholder="e.g. Suez Canal Transit Gate, Port Botany Terminal" required class="w-full text-xs px-3 py-2.5 rounded-xl bg-white/70 border border-white/80 text-[#25263A] focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Latitude (Optional)</label>
                    <input type="number" step="0.0001" name="latitude" placeholder="e.g. 29.9753" class="w-full text-xs px-3 py-2 rounded-xl bg-white/70 border border-white/80 text-[#25263A]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#25263A] mb-1">Longitude (Optional)</label>
                    <input type="number" step="0.0001" name="longitude" placeholder="e.g. 32.5599" class="w-full text-xs px-3 py-2 rounded-xl bg-white/70 border border-white/80 text-[#25263A]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#25263A] mb-1">Milestone Description</label>
                <textarea name="description" rows="2" placeholder="Vessel cleared maritime passage on schedule without incident." required class="w-full text-xs px-3 py-2 rounded-xl bg-white/70 border border-white/80 text-[#25263A]"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end space-x-3 border-t border-white/50">
                <button type="button" onclick="closeModal('addTrackingModal')" class="px-4 py-2 rounded-xl text-xs font-semibold text-[#778096]">Cancel</button>
                <button type="submit" class="glass-btn-primary px-5 py-2 text-xs font-bold shadow-md">Post Milestone</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 3: SHIPMENT DETAILS VIEWER (AJAX) -->
<!-- ========================================== -->
<div id="shipmentDetailModal" class="fixed inset-0 z-50 hidden bg-[#25263A]/40 backdrop-blur-md flex items-center justify-center p-4 overflow-y-auto">
    <div class="glass-card max-w-4xl w-full p-6 sm:p-8 bg-white/90 border border-white shadow-2xl relative my-8">
        <div class="flex items-center justify-between pb-4 border-b border-white/60">
            <div>
                <div class="flex items-center space-x-2.5">
                    <span id="modalShipmentNumber" class="text-xl font-extrabold text-[#25263A]">CAV-0000</span>
                    <span id="modalShipmentBadge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E3F0F8] text-[#829BB8]">STATUS</span>
                </div>
                <p id="modalCargoType" class="text-xs text-[#778096] mt-0.5">Electronics Consignment</p>
            </div>
            <button onclick="closeModal('shipmentDetailModal')" class="w-8 h-8 rounded-xl bg-white/70 hover:bg-white text-[#778096] flex items-center justify-center">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="mt-6 space-y-6 max-h-[70vh] overflow-y-auto pr-2" id="modalDetailContent">
            <!-- Loading placeholder -->
            <div class="py-12 text-center text-xs text-[#778096]">
                Loading shipment telemetry details...
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // -------------------------------------------------------------
    // MODAL HELPERS
    // -------------------------------------------------------------
    function openModal(id) {
        document.getElementById(id)?.classList.remove('hidden');
    }
    function closeModal(id) {
        document.getElementById(id)?.classList.add('hidden');
    }

    // -------------------------------------------------------------
    // GETTING STARTED CHECKLIST TOGGLE (AJAX)
    // -------------------------------------------------------------
    function toggleChecklist(key) {
        fetch("{{ route('settings.toggle') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ key: key })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const itemEl = document.getElementById('checkItem-' + key);
                const iconEl = document.getElementById('checkIcon-' + key);
                const pctText = document.getElementById('gettingStartedPctText');
                const progBar = document.getElementById('gettingStartedProgressBar');

                if (data.is_completed) {
                    itemEl.classList.remove('bg-white/35', 'border-white/60');
                    itemEl.classList.add('bg-white/65', 'border-[#A8D5BE]/60', 'shadow-xs');
                    iconEl.classList.remove('border-[#778096]/40', 'bg-white/60', 'text-transparent');
                    iconEl.classList.add('bg-[#A8D5BE]', 'border-[#A8D5BE]', 'text-white', 'shadow-xs');
                } else {
                    itemEl.classList.remove('bg-white/65', 'border-[#A8D5BE]/60', 'shadow-xs');
                    itemEl.classList.add('bg-white/35', 'border-white/60');
                    iconEl.classList.remove('bg-[#A8D5BE]', 'border-[#A8D5BE]', 'text-white', 'shadow-xs');
                    iconEl.classList.add('border-[#778096]/40', 'bg-white/60', 'text-transparent');
                }

                pctText.innerText = data.progress + '%';
                progBar.style.width = data.progress + '%';
            }
        })
        .catch(err => console.error(err));
    }

    // -------------------------------------------------------------
    // SHIPMENT TABLE FILTER & SEARCH
    // -------------------------------------------------------------
    function filterTable(status) {
        document.querySelectorAll('.filter-tab').forEach(tab => {
            if (tab.dataset.status === status) {
                tab.className = "filter-tab px-3 py-1 rounded-lg font-semibold bg-white text-[#25263A] shadow-xs";
            } else {
                tab.className = "filter-tab px-3 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A]";
            }
        });

        const rows = document.querySelectorAll('.shipment-row');
        rows.forEach(row => {
            if (status === 'ALL' || row.dataset.status === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    document.getElementById('shipmentSearchInput')?.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        document.querySelectorAll('.shipment-row').forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });

    // -------------------------------------------------------------
    // QUICK TRACKING COORDINATE PRESETS (Add Tracking Modal Helper)
    // -------------------------------------------------------------
    function quickFillTrackingCoords(type) {
        const sel = document.getElementById('trackingShipmentSelect');
        if (!sel || !sel.value) return;
        const targetId = parseInt(sel.value);
        const route = mapRoutesData.find(r => r.id === targetId);
        if (!route) return;

        const latInput = document.querySelector('input[name="latitude"]');
        const lngInput = document.querySelector('input[name="longitude"]');
        const locInput = document.querySelector('input[name="location_name"]');

        if (type === 'origin') {
            if (latInput) latInput.value = route.origin.lat.toFixed(4);
            if (lngInput) lngInput.value = route.origin.lng.toFixed(4);
            if (locInput) locInput.value = `${route.origin.name} (${route.origin.city})`;
        } else if (type === 'destination') {
            if (latInput) latInput.value = route.destination.lat.toFixed(4);
            if (lngInput) lngInput.value = route.destination.lng.toFixed(4);
            if (locInput) locInput.value = `${route.destination.name} (${route.destination.city})`;
        } else if (type === 'midpoint') {
            const midLat = (route.origin.lat + route.destination.lat) / 2;
            const midLng = (route.origin.lng + route.destination.lng) / 2;
            if (latInput) latInput.value = midLat.toFixed(4);
            if (lngInput) lngInput.value = midLng.toFixed(4);
            if (locInput) locInput.value = `International Corridor Waypoint (${route.transport_mode})`;
        }
    }

    // -------------------------------------------------------------
    // VIEW DETAILS MODAL AJAX LOADER & DEDICATED ROUTE MAP
    // -------------------------------------------------------------
    let modalMapInstance = null;
    let modalMilestoneMarkers = [];

    function viewShipmentDetails(id) {
        openModal('shipmentDetailModal');
        const content = document.getElementById('modalDetailContent');
        content.innerHTML = `<div class="py-12 text-center text-xs text-[#778096] flex items-center justify-center space-x-2">
            <span class="w-3 h-3 rounded-full bg-[#829BB8] animate-ping"></span>
            <span>Loading telemetry & spatial consignment data...</span>
        </div>`;

        fetch(`/shipments/${id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            const s = data.shipment;

            document.getElementById('modalShipmentNumber').innerText = s.shipment_number;
            document.getElementById('modalCargoType').innerText = `${s.cargo_type} • ${s.transport_mode} • ${s.carrier ? s.carrier.name : 'Carrier'}`;
            
            const badge = document.getElementById('modalShipmentBadge');
            badge.innerText = s.current_status;
            badge.className = `px-2.5 py-0.5 rounded-full text-xs font-bold ${
                s.current_status === 'DELIVERED' ? 'bg-[#A8D5BE]/35 text-[#2E6847] border border-[#A8D5BE]/60' : 
                (s.current_status === 'DELAYED' ? 'bg-[#F2C9A7]/45 text-[#914F19] border border-[#F2C9A7]/70' : 
                (s.current_status === 'EXCEPTION' ? 'bg-[#F1DCEB] text-[#9A3864] border border-[#E3ADC7]' : 'bg-[#E3F0F8] text-[#456A8F] border border-[#829BB8]/40'))
            }`;

            // Build Details HTML with Dedicated Interactive Route Map
            let html = `
                <!-- Overview Row -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 p-4 rounded-2xl bg-white/60 border border-white/80 text-xs shadow-xs">
                    <div>
                        <span class="text-[10px] text-[#778096] uppercase font-bold block">Origin Hub</span>
                        <p class="font-bold text-[#25263A] mt-0.5">${s.origin ? s.origin.city : 'N/A'}, ${s.origin ? s.origin.country : ''}</p>
                        <span class="text-[10px] text-[#778096]">${s.origin ? s.origin.name : ''}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#778096] uppercase font-bold block">Destination Hub</span>
                        <p class="font-bold text-[#25263A] mt-0.5">${s.destination ? s.destination.city : 'N/A'}, ${s.destination ? s.destination.country : ''}</p>
                        <span class="text-[10px] text-[#778096]">${s.destination ? s.destination.name : ''}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#778096] uppercase font-bold block">Consignment Volume</span>
                        <p class="font-bold text-[#25263A] mt-0.5">${s.total_packages} Packages</p>
                        <span class="text-[10px] text-[#778096]">${s.total_weight} kg / ${s.total_volume || '0'} m³</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-[#778096] uppercase font-bold block">Freight Valuation</span>
                        <p class="font-bold text-[#25263A] mt-0.5">$${Number(s.shipping_cost).toLocaleString()} USD</p>
                        <span class="text-[10px] text-[#829BB8] font-semibold">${s.transport_mode}</span>
                    </div>
                </div>

                <!-- DEDICATED INTERACTIVE ROUTE MAP FOR THIS SHIPMENT (UAS Slide 07 & 09) -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2">
                            <span class="font-extrabold text-[#25263A] uppercase tracking-wider flex items-center space-x-1.5">
                                <i data-lucide="map" class="w-3.5 h-3.5 text-[#829BB8]"></i>
                                <span>Shipment Geodesic Path & Checkpoint Milestones</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/70 border border-white text-[#778096]">
                                Interactive Telemetry
                            </span>
                        </div>
                        <span id="modalRouteDistanceText" class="text-[11px] text-[#778096] font-medium hidden sm:inline"></span>
                    </div>

                    <div class="relative w-full h-64 sm:h-72 rounded-2xl overflow-hidden border border-white/80 shadow-inner bg-slate-100" style="min-height: 280px; height: 280px;">
                        <div id="modalShipmentMap" style="min-height: 280px; height: 280px; width: 100%; position: relative; z-index: 1;"></div>

                        <!-- Live Weather Overlay for Current Telemetry Coordinate -->
                        <div id="modalWeatherOverlay" class="absolute bottom-3 left-3 z-[500] glass-card px-3.5 py-1.5 border border-white/90 text-[11px] flex items-center space-x-2 shadow-lg">
                            <span class="w-2 h-2 rounded-full bg-[#10B981] animate-ping"></span>
                            <span id="modalWeatherText" class="font-bold text-[#25263A]">Fetching live corridor weather...</span>
                        </div>
                    </div>
                </div>

                <!-- Timeline Milestones -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-xs font-bold text-[#25263A] uppercase tracking-wider">Live Checkpoint Milestones (Chronological)</h4>
                        <span class="text-[10px] text-[#778096]">Click any milestone to focus on map</span>
                    </div>
                    <div class="space-y-2.5 relative before:absolute before:inset-0 before:left-3 before:w-0.5 before:bg-[#829BB8]/30">
            `;

            if (s.tracking_events && s.tracking_events.length > 0) {
                s.tracking_events.forEach((evt, idx) => {
                    const hasCoords = evt.latitude && evt.longitude;
                    html += `
                        <div class="relative flex items-start space-x-3 pl-1 group cursor-pointer" 
                             onclick="${hasCoords ? `focusModalMilestone(${evt.latitude}, ${evt.longitude}, '${evt.status}', '${evt.location_name.replace(/'/g, "\\'")}')` : ''}">
                            <div class="w-6 h-6 rounded-full ${evt.is_exception ? 'bg-rose-500 ring-4 ring-rose-100' : 'bg-[#829BB8] ring-4 ring-[#829BB8]/20'} flex items-center justify-center text-white text-[10px] font-bold shrink-0 mt-0.5 z-10 shadow-xs">
                                ${idx + 1}
                            </div>
                            <div class="flex-1 p-3 rounded-xl bg-white/65 hover:bg-white border border-white/80 text-xs transition shadow-2xs">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <span class="font-bold text-[#25263A]">${evt.status} — ${evt.location_name}</span>
                                        ${hasCoords ? `<span class="text-[10px] text-[#829BB8] font-mono">[${Number(evt.latitude).toFixed(2)}, ${Number(evt.longitude).toFixed(2)}]</span>` : ''}
                                    </div>
                                    <span class="text-[10px] text-[#778096] font-medium">${new Date(evt.event_time).toLocaleString()}</span>
                                </div>
                                <p class="text-[11px] text-[#778096] mt-1">${evt.description}</p>
                            </div>
                        </div>
                    `;
                });
            } else {
                html += `<div class="text-xs text-[#778096] pl-6 py-2">No tracking events recorded yet.</div>`;
            }

            html += `
                    </div>
                </div>

                <!-- Consignment Items List -->
                <div>
                    <h4 class="text-xs font-bold text-[#25263A] uppercase tracking-wider mb-2">Declared Consignment Manifest</h4>
                    <div class="space-y-2">
            `;

            if (s.items && s.items.length > 0) {
                s.items.forEach(item => {
                    html += `
                        <div class="flex items-center justify-between p-3 rounded-xl bg-white/50 border border-white/70 text-xs">
                            <div>
                                <span class="font-semibold text-[#25263A] block">${item.item_name}</span>
                                <span class="text-[10px] text-[#778096]">${item.description} (HS Code: ${item.hs_code || 'N/A'})</span>
                            </div>
                            <div class="text-right">
                                <span class="font-bold text-[#25263A]">${item.quantity} ${item.unit} (${item.weight} kg)</span>
                                <span class="text-[10px] text-[#829BB8] font-semibold block">$${Number(item.declared_value).toLocaleString()} USD declared</span>
                            </div>
                        </div>
                    `;
                });
            }

            html += `
                    </div>
                </div>
            `;

            content.innerHTML = html;
            if (window.lucide) lucide.createIcons();

            // Initialize Dedicated Map for this shipment after DOM update
            setTimeout(() => {
                initModalShipmentMap(s);
            }, 100);
        })
        .catch(err => {
            console.error(err);
            content.innerHTML = `<div class="py-12 text-center text-xs text-rose-600">Failed to load shipment details.</div>`;
        });
    }

    function initModalShipmentMap(s) {
        if (modalMapInstance) {
            modalMapInstance.remove();
            modalMapInstance = null;
        }

        const mapEl = document.getElementById('modalShipmentMap');
        if (!mapEl) return;

        modalMapInstance = L.map('modalShipmentMap', {
            zoomControl: false,
            attributionControl: true
        });

        // Add Google Maps layer for modal map as default (matches user reference)
        L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            attribution: '&copy; Google Maps',
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
            maxZoom: 20
        }).addTo(modalMapInstance);

        L.control.zoom({ position: 'topright' }).addTo(modalMapInstance);

        modalMilestoneMarkers = [];
        const latLngs = [];

        // 1. Origin Marker
        if (s.origin && s.origin.latitude && s.origin.longitude) {
            const originCoord = [parseFloat(s.origin.latitude), parseFloat(s.origin.longitude)];
            latLngs.push(originCoord);

            const originIcon = createTerminalIcon(s.origin.type, s.origin.city, true);
            L.marker(originCoord, { icon: originIcon })
                .bindPopup(`<b>Origin Hub:</b> ${s.origin.name}<br/>${s.origin.city}, ${s.origin.country}`)
                .addTo(modalMapInstance);
        }

        // 2. Tracking Milestones
        if (s.tracking_events && s.tracking_events.length > 0) {
            s.tracking_events.forEach((evt, idx) => {
                if (evt.latitude && evt.longitude) {
                    const c = [parseFloat(evt.latitude), parseFloat(evt.longitude)];
                    latLngs.push(c);

                    const mIcon = createMilestoneIcon(idx + 1, evt.status, evt.is_exception);
                    const marker = L.marker(c, { icon: mIcon })
                        .bindPopup(`
                            <div class="text-xs p-1">
                                <b>Step ${idx + 1}: ${evt.status}</b><br/>
                                <span style="color:#778096;">${evt.location_name}</span><br/>
                                <span style="font-size:10px; color:#829BB8;">${new Date(evt.event_time).toLocaleString()}</span>
                            </div>
                        `)
                        .addTo(modalMapInstance);

                    modalMilestoneMarkers.push({ lat: c[0], lng: c[1], marker });
                }
            });
        }

        // 3. Destination Marker
        if (s.destination && s.destination.latitude && s.destination.longitude) {
            const destCoord = [parseFloat(s.destination.latitude), parseFloat(s.destination.longitude)];
            latLngs.push(destCoord);

            const destIcon = createTerminalIcon(s.destination.type, s.destination.city, false);
            L.marker(destCoord, { icon: destIcon })
                .bindPopup(`<b>Destination Hub:</b> ${s.destination.name}<br/>${s.destination.city}, ${s.destination.country}`)
                .addTo(modalMapInstance);
        }

        // 4. Draw Route Polylines (Color coded by mode: Land, Sea, Air)
        if (latLngs.length >= 2) {
            const isLandMode = s.transport_mode === 'Land Transport';
            const isSeaMode = s.transport_mode === 'Sea Freight';
            const lineColor = s.current_status === 'DELIVERED' ? '#10B981' : 
                             (s.current_status === 'DELAYED' ? '#F59E0B' : 
                             (s.current_status === 'EXCEPTION' ? '#EF4444' : (isLandMode ? '#D97706' : (isSeaMode ? '#0284C7' : '#7C3AED'))));

            // Completed path
            L.polyline(latLngs, {
                color: lineColor,
                weight: 4.5,
                opacity: 0.9,
                lineCap: 'round',
                lineJoin: 'round'
            }).addTo(modalMapInstance);

            // If not delivered, draw animated flow dash to destination
            if (s.current_status !== 'DELIVERED' && latLngs.length > 1) {
                const lastPoint = latLngs[latLngs.length - 2];
                const destPoint = latLngs[latLngs.length - 1];
                L.polyline([lastPoint, destPoint], {
                    color: lineColor,
                    weight: 4,
                    opacity: 0.9,
                    className: 'leaflet-flow-path',
                    lineCap: 'round'
                }).addTo(modalMapInstance);
            }

            modalMapInstance.fitBounds(L.latLngBounds(latLngs), { padding: [45, 45] });
        } else {
            modalMapInstance.setView([-2.0, 105.0], 4);
        }

        // Fetch Live Weather for modal current position
        const targetLat = latLngs.length > 0 ? latLngs[latLngs.length - 1][0] : -6.10389;
        const targetLng = latLngs.length > 0 ? latLngs[latLngs.length - 1][1] : 106.88333;
        
        fetch(`/api/weather?lat=${targetLat}&lng=${targetLng}`)
            .then(res => res.json())
            .then(resData => {
                const w = resData.data;
                const weatherTextEl = document.getElementById('modalWeatherText');
                if (weatherTextEl && w) {
                    weatherTextEl.innerHTML = `🌤️ ${w.condition} • <b>${w.temperature}°C</b> • Angin: ${w.wind_speed} km/h • Kelembaban: ${w.humidity}%`;
                }
            })
            .catch(() => {
                const weatherTextEl = document.getElementById('modalWeatherText');
                if (weatherTextEl) weatherTextEl.innerText = `🌤️ Telemetri Koridor: 28.5°C • Angin Normal`;
            });

        setTimeout(() => {
            if (modalMapInstance) modalMapInstance.invalidateSize();
        }, 300);
    }

    function focusModalMilestone(lat, lng, status, locName) {
        if (!modalMapInstance) return;
        modalMapInstance.flyTo([lat, lng], 6.5, { duration: 1.0 });
        const target = modalMilestoneMarkers.find(m => Math.abs(m.lat - lat) < 0.001 && Math.abs(m.lng - lng) < 0.001);
        if (target && target.marker) {
            target.marker.openPopup();
        }
    }

    // -------------------------------------------------------------
    // LEAFLET GLOBAL COMMAND MAP (Section 8) — GOOGLE MAPS THEME
    // -------------------------------------------------------------
    let mapInstance = null;
    let baseLayers = {};
    let currentBaseLayer = 'google';
    let terminalsLayerGroup = null;
    let routesLayerGroup = null;
    let vesselsLayerGroup = null;

    let currentStatusFilter = 'ALL';
    let currentModeFilter = 'ALL';
    let shipmentMarkers = {}; // id -> { marker, polyline, data }

    const mapRoutesData = @json($mapRoutes);
    const locationsData = @json($locations);

    function initGlobalMap() {
        if (mapInstance) return;

        const mapEl = document.getElementById('caviaGlobalMap');
        if (!mapEl) return;

        if (typeof L === 'undefined') {
            console.warn('Leaflet L not ready, retrying in 150ms...');
            setTimeout(initGlobalMap, 150);
            return;
        }

        try {
            // Centered around Indonesia, Indian Ocean & Southeast Asia (Matches user reference image)
            mapInstance = L.map('caviaGlobalMap', {
                zoomControl: false,
                attributionControl: true
            }).setView([-2.0, 105.0], 3);

            // 1. Google Maps Standard (Default - Identical to user photo!)
            baseLayers.google = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                attribution: '&copy; <a href="https://maps.google.com" target="_blank">Google Maps</a>',
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                maxZoom: 20
            }).addTo(mapInstance);

            // 2. Google Maps Satellite Hybrid
            baseLayers.googleSatellite = L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                attribution: '&copy; <a href="https://maps.google.com" target="_blank">Google Maps Satellite</a>',
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                maxZoom: 20
            });

            // 3. Google Maps Terrain / Medan
            baseLayers.googleTerrain = L.tileLayer('https://{s}.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
                attribution: '&copy; <a href="https://maps.google.com" target="_blank">Google Maps Terrain</a>',
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                maxZoom: 20
            });

            // 4. CartoDB Voyager
            baseLayers.voyager = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; CARTO &copy; OSM',
                subdomains: 'abcd',
                maxZoom: 19
            });

            // 5. CartoDB Dark Matter
            baseLayers.dark = L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                attribution: '&copy; CARTO &copy; OSM',
                subdomains: 'abcd',
                maxZoom: 19
            });

            // Top-Right Modern Zoom Controls
            L.control.zoom({ position: 'topright' }).addTo(mapInstance);

            // Layer Groups
            terminalsLayerGroup = L.layerGroup().addTo(mapInstance);
            routesLayerGroup = L.layerGroup().addTo(mapInstance);
            vesselsLayerGroup = L.layerGroup().addTo(mapInstance);

            // Plot All Fixed Locations (Terminals / Ports / Dry Ports)
            plotGlobalLocations();

            // Render Routes for Jalur Darat & Jalur Laut with Geodesic Curves & Animated Beacons
            renderMapRoutes();

            // Load Global Corridor Weather Telemetry Indicator
            loadCorridorWeatherTelemetry();

            // Force multiple layout recalculations so Leaflet fills the container immediately
            setTimeout(() => { if (mapInstance) mapInstance.invalidateSize(true); }, 100);
            setTimeout(() => { if (mapInstance) mapInstance.invalidateSize(true); }, 350);
            setTimeout(() => { if (mapInstance) mapInstance.invalidateSize(true); }, 900);
        } catch (err) {
            console.error('Error initializing CAVIA global map:', err);
        }
    }

    // Switch Base Map Style (Google Maps, Satellite, Terrain, Dark, Voyager)
    function switchBaseMap(style) {
        if (!baseLayers[style]) return;
        Object.keys(baseLayers).forEach(key => {
            if (mapInstance.hasLayer(baseLayers[key])) {
                mapInstance.removeLayer(baseLayers[key]);
            }
        });
        baseLayers[style].addTo(mapInstance);
        currentBaseLayer = style;

        // Update button states
        document.querySelectorAll('.layer-btn').forEach(btn => {
            btn.className = 'layer-btn px-2.5 py-1 rounded-lg font-medium text-[#778096] hover:text-[#25263A] transition';
        });
        const activeBtn = document.getElementById('btnLayer' + style.charAt(0).toUpperCase() + style.slice(1));
        if (activeBtn) {
            activeBtn.className = 'layer-btn px-2.5 py-1 rounded-lg font-bold bg-white text-[#25263A] shadow-xs transition';
        }
    }

    // Plot Global Hub Locations
    function plotGlobalLocations() {
        terminalsLayerGroup.clearLayers();
        locationsData.forEach(loc => {
            const isPort = loc.type === 'Port';
            const pinColor = isPort ? '#0284C7' : '#D97706'; // Port = Blue, Dry Port/Warehouse = Amber
            const locIcon = L.divIcon({
                className: 'custom-loc-marker',
                html: `
                    <div class="group cursor-pointer flex flex-col items-center" style="transform: translate(-50%, -50%);">
                        <div style="width: 15px; height: 15px; background: ${pinColor}; border: 2.5px solid #FFFFFF; border-radius: 50%; box-shadow: 0 2px 8px rgba(0,0,0,0.35); transition: transform 0.2s;" class="group-hover:scale-125"></div>
                        <div style="background: rgba(37,38,58,0.88); color: white; font-size: 9px; font-weight: 700; padding: 1.5px 5px; border-radius: 5px; white-space: nowrap; margin-top: 2px; opacity: 0; pointer-events: none;" class="group-hover:opacity-100 transition-opacity">
                            ${loc.city} (${loc.code})
                        </div>
                    </div>
                `,
                iconSize: [15, 15],
                iconAnchor: [7.5, 7.5]
            });

            L.marker([loc.latitude, loc.longitude], { icon: locIcon })
                .bindPopup(`
                    <div style="font-size: 11px; padding: 4px; font-family: 'Inter', sans-serif;">
                        <span style="background: ${pinColor}25; color: ${pinColor}; font-weight: 800; font-size: 9px; padding: 2px 6px; border-radius: 6px;">
                            ${isPort ? '⚓ PELABUHAN LAUT' : '🏢 TERMINAL DARAT / GUDANG'}
                        </span>
                        <div style="font-weight: 800; font-size: 13px; color: #25263A; margin-top: 4px;">${loc.name}</div>
                        <div style="color: #778096; margin-top: 2px;">${loc.city}, ${loc.country} (${loc.code})</div>
                        <div style="color: #829BB8; font-weight: 600; font-size: 10px; margin-top: 2px;">Koordinat: ${Number(loc.latitude).toFixed(3)}, ${Number(loc.longitude).toFixed(3)}</div>
                    </div>
                `)
                .addTo(terminalsLayerGroup);
        });
    }

    // Geodesic / Curved Path Generator
    function getCurvedPath(p1, p2, bend = 0.10, steps = 25) {
        const lat1 = p1[0], lng1 = p1[1];
        const lat2 = p2[0], lng2 = p2[1];
        const midLat = (lat1 + lat2) / 2;
        const midLng = (lng1 + lng2) / 2;
        const dLat = lat2 - lat1;
        const dLng = lng2 - lng1;
        const dist = Math.sqrt(dLat * dLat + dLng * dLng);
        const normalX = -dLng / (dist || 1);
        const normalY = dLat / (dist || 1);
        const factor = lat1 >= 0 ? 1 : -1;
        const ctrlLat = midLat + normalY * dist * bend * factor;
        const ctrlLng = midLng + normalX * dist * bend * factor;
        const pts = [];
        for (let i = 0; i <= steps; i++) {
            const t = i / steps;
            const it = 1 - t;
            pts.push([
                it * it * lat1 + 2 * it * t * ctrlLat + t * t * lat2,
                it * it * lng1 + 2 * it * t * ctrlLng + t * t * lng2
            ]);
        }
        return pts;
    }

    // Render Routes for Jalur Darat & Jalur Laut
    function renderMapRoutes() {
        routesLayerGroup.clearLayers();
        vesselsLayerGroup.clearLayers();
        shipmentMarkers = {};

        const filtered = mapRoutesData.filter(r => {
            const matchStatus = (currentStatusFilter === 'ALL') || (r.status === currentStatusFilter);
            const matchMode = (currentModeFilter === 'ALL') || (r.transport_mode === currentModeFilter);
            return matchStatus && matchMode;
        });

        // Update counter badge
        const counterEl = document.getElementById('mapVisibleCount');
        if (counterEl) {
            counterEl.innerText = `${filtered.length} active`;
        }

        filtered.forEach(r => {
            const isLand = r.transport_mode === 'Land Transport';
            const isSea = r.transport_mode === 'Sea Freight';
            const isAir = r.transport_mode === 'Air Freight';

            // Distinctive colors for Darat (Amber/Gold), Laut (Cyan/Blue), Udara (Purple)
            let routeColor = r.color;
            if (r.status === 'IN_TRANSIT' || r.status === 'PICKED_UP' || r.status === 'BOOKED' || r.status === 'CREATED') {
                if (isLand) routeColor = '#D97706';      // Amber Highway / Tol
                else if (isSea) routeColor = '#0284C7';  // Ocean Blue / Jalur Laut
                else if (isAir) routeColor = '#7C3AED';  // Purple Air Cargo
                else routeColor = '#DB2777';             // Multimodal
            }

            const originCoord = [r.origin.lat, r.origin.lng];
            const destCoord = [r.destination.lat, r.destination.lng];
            const currentCoord = [r.current_point.lat, r.current_point.lng];

            // 1. Generate path (straight-road style for short distance land transport, curved for maritime)
            const bendFactor = isLand ? 0.03 : 0.09;
            const path1 = getCurvedPath(originCoord, currentCoord, bendFactor, 18);
            const path2 = getCurvedPath(currentCoord, destCoord, bendFactor, 18);

            // Completed segment
            const completedLine = L.polyline(path1, {
                color: routeColor,
                weight: isLand ? 4.5 : 4,
                opacity: 0.88,
                lineCap: 'round',
                lineJoin: 'round'
            }).addTo(routesLayerGroup);

            // Remaining active transit segment (animated dashed flow)
            let remainingLine = null;
            if (r.status !== 'DELIVERED') {
                remainingLine = L.polyline(path2, {
                    color: routeColor,
                    weight: isLand ? 4 : 3.5,
                    opacity: 0.85,
                    className: 'leaflet-flow-path',
                    lineCap: 'round',
                    lineJoin: 'round'
                }).addTo(routesLayerGroup);
            }

            // Route hover highlight tooltip
            const modeIconStr = isLand ? '🚚 Darat' : (isSea ? '🚢 Laut' : '✈️ Udara');
            const tooltipContent = `<b>[${modeIconStr}] ${r.number}</b> &bull; ${r.carrier} (${r.origin.city} &rarr; ${r.destination.city})`;
            completedLine.bindTooltip(tooltipContent, { sticky: true });
            if (remainingLine) remainingLine.bindTooltip(tooltipContent, { sticky: true });

            // 2. Mode-Specific Moving Vehicle Marker with Pulsing Radar (Truck for Darat, Ship for Laut)
            const vesselIcon = createVesselIcon(routeColor, r.transport_mode, r.status);
            const vesselMarker = L.marker(currentCoord, { icon: vesselIcon })
                .bindPopup(buildPopupHtml(r, routeColor), { minWidth: 290, maxWidth: 330 })
                .addTo(vesselsLayerGroup);

            // Fetch live weather when popup opens
            vesselMarker.on('popupopen', function () {
                fetchPopupWeather(r.id, currentCoord[0], currentCoord[1]);
                if (window.lucide) lucide.createIcons();
            });

            // Store reference
            shipmentMarkers[r.id] = {
                vesselMarker,
                completedLine,
                remainingLine,
                coord: currentCoord,
                data: r
            };
        });
    }

    // Create Mode-Specific Vehicle DivIcon (Truck for Darat, Ship for Laut, Plane for Udara)
    function createVesselIcon(color, mode, status) {
        const isAirplane = mode === 'Air Freight';
        const isTruck = mode === 'Land Transport';

        let svgIcon = '';
        if (isAirplane) {
            // Air Cargo Plane
            svgIcon = `<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.3c.4-.2.6-.6.5-1.1z" fill="white"/>`;
        } else if (isTruck) {
            // Heavy Logistics Truck (Jalur Darat)
            svgIcon = `<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2m10 0h2a1 1 0 0 0 1-1v-3.5a1.5 1.5 0 0 0-.44-1.06L18 9.88A1.5 1.5 0 0 0 16.94 9.5H14m0 8.5h-3m8 0a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zm-12 0a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>`;
        } else {
            // Container Ship / Vessel (Jalur Laut)
            svgIcon = `<path d="M2 20a6 6 0 0 0 10 0 6 6 0 0 0 10 0M4 17l1.5-6h13l1.5 6M9 11V4h6v7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>`;
        }

        return L.divIcon({
            className: 'custom-vessel-marker-wrap',
            html: `
                <div class="relative flex items-center justify-center cursor-pointer" style="width: 40px; height: 40px;">
                    <!-- Animated Radar Beacon -->
                    <div class="radar-beacon" style="background: ${color}35; border: 1.5px solid ${color}80;"></div>
                    <!-- Core Vehicle Circle Badge -->
                    <div style="width: 32px; height: 32px; background: ${color}; border: 2.5px solid #FFFFFF; border-radius: 50%; box-shadow: 0 4px 14px ${color}70; display: flex; align-items: center; justify-content: center; z-index: 2; transition: transform 0.2s;" class="hover:scale-110">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" style="display: block;">
                            ${svgIcon}
                        </svg>
                    </div>
                </div>
            `,
            iconSize: [40, 40],
            iconAnchor: [20, 20]
        });
    }

    // Terminal Pin Icon
    function createTerminalIcon(type, city, isOrigin = true) {
        const bgColor = isOrigin ? '#10B981' : '#6366F1';
        const iconSvg = isOrigin ? 
            `<path d="M12 2a4 4 0 0 0-4 4c0 1.5.8 2.8 2 3.5V14H8a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-1a1 1 0 0 0-1-1h-2V9.5c1.2-.7 2-2 2-3.5a4 4 0 0 0-4-4zm0 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4z" fill="white"/>` :
            `<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1zM4 22v-7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>`;

        return L.divIcon({
            className: 'custom-terminal-marker',
            html: `
                <div class="group cursor-pointer flex flex-col items-center" style="transform: translate(-50%, -100%);">
                    <div style="width: 28px; height: 28px; background: ${bgColor}; border: 2.5px solid #FFFFFF; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.22); display: flex; align-items: center; justify-content: center;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                            ${iconSvg}
                        </svg>
                    </div>
                    <div style="width: 2px; height: 5px; background: ${bgColor};"></div>
                    <div style="background: rgba(37,38,58,0.9); color: white; font-size: 9px; font-weight: 700; padding: 1px 5px; border-radius: 6px; white-space: nowrap; margin-top: -2px; box-shadow: 0 2px 6px rgba(0,0,0,0.2);">
                        ${city}
                    </div>
                </div>
            `,
            iconSize: [28, 42],
            iconAnchor: [14, 42]
        });
    }

    // Milestone Pin Icon
    function createMilestoneIcon(number, status, isException = false) {
        const bg = isException ? '#EF4444' : (status === 'DELIVERED' ? '#10B981' : '#3B82F6');
        return L.divIcon({
            className: 'custom-milestone-marker',
            html: `
                <div style="width: 22px; height: 22px; background: ${bg}; border: 2px solid #FFFFFF; border-radius: 50%; box-shadow: 0 2px 8px rgba(0,0,0,0.25); display: flex; align-items: center; justify-content: center; color: white; font-size: 10px; font-weight: 800;">
                    ${number}
                </div>
            `,
            iconSize: [22, 22],
            iconAnchor: [11, 11]
        });
    }

    // Build Rich Glassmorphic Popup HTML with Mode Distinction (Darat vs Laut)
    function buildPopupHtml(r, themeColor) {
        const isDelayed = r.is_delayed || r.status === 'DELAYED';
        const isException = r.status === 'EXCEPTION';
        const isLand = r.transport_mode === 'Land Transport';
        const isSea = r.transport_mode === 'Sea Freight';
        const isAir = r.transport_mode === 'Air Freight';

        const statusBg = isException ? 'bg-rose-100 text-rose-700 border-rose-300' :
                         (isDelayed ? 'bg-amber-100 text-amber-800 border-amber-300' :
                         (r.status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-700 border-emerald-300' : 'bg-blue-100 text-blue-700 border-blue-300'));

        const modeBadge = isLand ?
            `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 flex items-center space-x-1"><span>🚚</span><span>JALUR DARAT</span></span>` :
            (isSea ?
            `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-300 flex items-center space-x-1"><span>🚢</span><span>JALUR LAUT</span></span>` :
            (isAir ?
            `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-300 flex items-center space-x-1"><span>✈️</span><span>JALUR UDARA</span></span>` :
            `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-pink-100 text-pink-800 border border-pink-300 flex items-center space-x-1"><span>🌐</span><span>MULTIMODAL</span></span>`));

        return `
            <div style="min-width: 280px; max-width: 320px; font-family: 'Inter', sans-serif;" class="p-4 space-y-3">
                <!-- Header with Mode Badge -->
                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-[#25263A] font-bold text-[10px] border border-slate-200">
                            ${r.carrier_code || 'EXP'}
                        </span>
                        <div>
                            <span class="font-extrabold text-[#25263A] text-sm block leading-tight">${r.number}</span>
                            <span class="text-[10px] text-[#778096] font-medium">${r.carrier}</span>
                        </div>
                    </div>
                    <div>${modeBadge}</div>
                </div>

                <!-- Status Pill & Mode Indicator -->
                <div class="flex items-center justify-between">
                    <span class="text-xs text-[#778096]">Status Pelacakan:</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${statusBg} flex items-center space-x-1">
                        <span class="w-1.5 h-1.5 rounded-full ${r.status === 'DELIVERED' ? 'bg-emerald-500' : (isDelayed ? 'bg-amber-500' : (isException ? 'bg-rose-500' : 'bg-blue-500'))} animate-ping"></span>
                        <span>${r.status}</span>
                    </span>
                </div>

                <!-- Route Segment -->
                <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 text-xs">
                    <div>
                        <span class="text-[9px] uppercase tracking-wider text-[#778096] font-bold block">Kota Asal</span>
                        <span class="font-bold text-[#25263A] block truncate">${r.origin.city}</span>
                        <span class="text-[10px] text-[#778096]">${r.origin.country}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[9px] uppercase tracking-wider text-[#778096] font-bold block">Kota Tujuan</span>
                        <span class="font-bold text-[#25263A] block truncate">${r.destination.city}</span>
                        <span class="text-[10px] text-[#778096]">${r.destination.country}</span>
                    </div>
                </div>

                <!-- Live Checkpoint & Cargo -->
                <div class="text-xs space-y-1">
                    <div class="flex items-center justify-between text-[#778096] text-[11px]">
                        <span class="font-medium">Posisi Checkpoint:</span>
                        <span class="font-semibold text-[#25263A]">${r.cargo}</span>
                    </div>
                    <p class="font-bold text-[#25263A] text-xs leading-snug">${r.current_point.name}</p>
                    <div class="flex items-center justify-between text-[10px] text-[#778096] pt-0.5">
                        <span>Estimasi Tiba: <b class="text-[#25263A]">${r.eta}</b></span>
                        <span>${r.total_packages} koli &bull; ${r.total_weight} kg</span>
                    </div>
                </div>

                <!-- Real-Time Weather Widget (UAS Slide 09) -->
                <div id="popupWeather-${r.id}" class="p-2.5 rounded-xl bg-blue-50/70 border border-blue-100/80 text-[11px] flex items-center justify-between">
                    <span class="text-[#778096] flex items-center space-x-1.5">
                        <span>🌤️ Telemetri Cuaca:</span>
                    </span>
                    <span class="font-bold text-[#25263A]" id="popupWeatherVal-${r.id}">
                        Memuat telemetri...
                    </span>
                </div>

                <!-- Action Button -->
                <div class="pt-1">
                    <button onclick="viewShipmentDetails(${r.id})" class="w-full py-2 px-3 rounded-xl bg-gradient-to-r from-[#829BB8] to-[#6E88A6] hover:from-[#748DAA] hover:to-[#5F7A99] text-white font-bold text-xs shadow-sm flex items-center justify-center space-x-1.5 transition">
                        <span>Lihat Rute Lengkap & Milestones</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        `;
    }

    // Fetch Weather for Popup
    function fetchPopupWeather(id, lat, lng) {
        const valEl = document.getElementById(`popupWeatherVal-${id}`);
        if (!valEl) return;

        fetch(`/api/weather?lat=${lat}&lng=${lng}`)
            .then(res => res.json())
            .then(resData => {
                const w = resData.data;
                if (w && valEl) {
                    valEl.innerHTML = `${w.condition} • <b>${w.temperature}°C</b> • ${w.wind_speed} km/h`;
                }
            })
            .catch(() => {
                if (valEl) valEl.innerText = 'Cuaca Cerah • 28°C';
            });
    }

    // Load Overall Corridor Weather
    function loadCorridorWeatherTelemetry() {
        const hud = document.getElementById('mapWeatherHUDText');
        if (!hud) return;

        fetch('/api/weather?lat=-6.1039&lng=106.8833')
            .then(res => res.json())
            .then(data => {
                if (data.data) {
                    const w = data.data;
                    hud.innerHTML = `Nusantara &bull; <b>${w.temperature}°C</b> (${w.condition})`;
                }
            })
            .catch(() => {
                hud.innerText = `Koridor Normal &bull; 28.5°C`;
            });
    }

    // Filter by Status
    function filterMapStatus(status) {
        currentStatusFilter = status;
        document.querySelectorAll('.map-status-pill').forEach(pill => {
            if (pill.getAttribute('data-status') === status) {
                pill.className = 'map-status-pill px-2.5 py-0.5 rounded-lg font-bold bg-[#25263A] text-white shadow-xs transition text-[11px]';
            } else {
                pill.className = 'map-status-pill px-2.5 py-0.5 rounded-lg font-medium bg-white/60 text-[#778096] hover:bg-white hover:text-[#25263A] transition text-[11px]';
            }
        });
        renderMapRoutes();
    }

    // Filter by Mode (Jalur Darat, Jalur Laut, Jalur Udara)
    function filterMapMode(mode) {
        currentModeFilter = mode;
        document.querySelectorAll('.map-mode-pill').forEach(pill => {
            if (pill.getAttribute('data-mode') === mode) {
                pill.className = 'map-mode-pill px-3 py-1 rounded-xl font-bold bg-[#25263A] text-white shadow-xs transition';
            } else {
                pill.className = 'map-mode-pill px-3 py-1 rounded-xl font-semibold bg-white/60 text-[#778096] hover:bg-white transition border border-white/70';
            }
        });
        renderMapRoutes();
    }

    // Reset View (Centers around Indonesia & Southeast Asia)
    function resetMapView() {
        if (mapInstance) {
            mapInstance.setView([-2.0, 105.0], 3);
        }
    }

    // Fit All Routes
    function fitAllRoutes() {
        if (!mapInstance) return;
        const pts = [];
        mapRoutesData.forEach(r => {
            pts.push([r.origin.lat, r.origin.lng]);
            pts.push([r.destination.lat, r.destination.lng]);
            pts.push([r.current_point.lat, r.current_point.lng]);
        });
        if (pts.length > 0) {
            mapInstance.fitBounds(L.latLngBounds(pts), { padding: [50, 50], maxZoom: 6 });
        }
    }

    // Fullscreen Toggle
    let isMapFullscreen = false;
    function toggleMapFullscreen() {
        const card = document.getElementById('globalMapCard');
        const exitBar = document.getElementById('mapExitFullscreenBar');
        const textExpand = document.getElementById('textMapExpand');
        if (!card) return;

        isMapFullscreen = !isMapFullscreen;
        if (isMapFullscreen) {
            card.classList.add('map-card-expanded');
            if (exitBar) exitBar.classList.remove('hidden');
            if (textExpand) textExpand.innerText = 'Exit';
        } else {
            card.classList.remove('map-card-expanded');
            if (exitBar) exitBar.classList.add('hidden');
            if (textExpand) textExpand.innerText = 'Expand';
        }

        setTimeout(() => {
            if (mapInstance) mapInstance.invalidateSize();
        }, 200);
    }

    // Locate Shipment from Table or Dropdown
    function locateShipmentOnMap(id) {
        const targetId = parseInt(id);
        const routeData = mapRoutesData.find(r => r.id === targetId);
        if (!routeData) return;

        // Reset filter if necessary
        if (currentStatusFilter !== 'ALL' && routeData.status !== currentStatusFilter) {
            filterMapStatus('ALL');
        }
        if (currentModeFilter !== 'ALL' && routeData.transport_mode !== currentModeFilter) {
            filterMapMode('ALL');
        }

        // Scroll smoothly to Global Map
        const mapSection = document.getElementById('globalMapSection');
        if (mapSection) {
            mapSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        setTimeout(() => {
            if (!mapInstance) return;
            const target = shipmentMarkers[targetId];
            if (target) {
                mapInstance.flyTo(target.coord, 6, { duration: 1.2 });
                setTimeout(() => {
                    target.vesselMarker.openPopup();
                }, 1300);
            }
        }, 400);
    }

    // -------------------------------------------------------------
    // INITIALIZATION & CHARTS (Sections 10 & 11)
    // -------------------------------------------------------------
    function initDashboard() {
        initGlobalMap();

        if (typeof Chart === 'undefined') {
            console.warn('Chart.js not loaded, skipping charts initialization');
            return;
        }

        // Common mini chart options
        const miniChartOpts = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            scales: {
                x: { display: false },
                y: { display: false }
            }
        };

        // 1. Mini Bar: Packages Moved
        const ctxPkg = document.getElementById('miniBarPackages')?.getContext('2d');
        if (ctxPkg) {
            new Chart(ctxPkg, {
                type: 'bar',
                data: {
                    labels: ['M1', 'M2', 'M3', 'M4', 'M5', 'M6'],
                    datasets: [{
                        data: @json($packagesHistory),
                        backgroundColor: '#829BB8',
                        borderRadius: 6,
                        barPercentage: 0.65
                    }]
                },
                options: miniChartOpts
            });
        }

        // 2. Mini Bar: Freight Cost
        const ctxCost = document.getElementById('miniBarCost')?.getContext('2d');
        if (ctxCost) {
            new Chart(ctxCost, {
                type: 'bar',
                data: {
                    labels: ['M1', 'M2', 'M3', 'M4', 'M5', 'M6'],
                    datasets: [{
                        data: @json($costHistory),
                        backgroundColor: '#C9B8D9',
                        borderRadius: 6,
                        barPercentage: 0.65
                    }]
                },
                options: miniChartOpts
            });
        }

        // 3. Mini Line: On-Time Delivery
        const ctxOnTime = document.getElementById('miniLineOnTime')?.getContext('2d');
        if (ctxOnTime) {
            const grad = ctxOnTime.createLinearGradient(0, 0, 0, 50);
            grad.addColorStop(0, 'rgba(168, 213, 190, 0.45)');
            grad.addColorStop(1, 'rgba(168, 213, 190, 0.0)');

            new Chart(ctxOnTime, {
                type: 'line',
                data: {
                    labels: ['1', '2', '3', '4', '5', '6'],
                    datasets: [{
                        data: @json($onTimeHistory),
                        borderColor: '#A8D5BE',
                        borderWidth: 2.5,
                        fill: true,
                        backgroundColor: grad,
                        tension: 0.4,
                        pointRadius: 0
                    }]
                },
                options: miniChartOpts
            });
        }

        // 4. Mini Line: Average Transit Time
        const ctxTransit = document.getElementById('miniLineTransit')?.getContext('2d');
        if (ctxTransit) {
            const grad2 = ctxTransit.createLinearGradient(0, 0, 0, 50);
            grad2.addColorStop(0, 'rgba(242, 201, 167, 0.45)');
            grad2.addColorStop(1, 'rgba(242, 201, 167, 0.0)');

            new Chart(ctxTransit, {
                type: 'line',
                data: {
                    labels: ['1', '2', '3', '4', '5', '6'],
                    datasets: [{
                        data: @json($transitHistory),
                        borderColor: '#F2C9A7',
                        borderWidth: 2.5,
                        fill: true,
                        backgroundColor: grad2,
                        tension: 0.4,
                        pointRadius: 0
                    }]
                },
                options: miniChartOpts
            });
        }

        // 5. 30-Day Cost Forecast Area Chart (Section 11)
        const ctxForecast = document.getElementById('costForecastChart')?.getContext('2d');
        if (ctxForecast) {
            const forecastGrad = ctxForecast.createLinearGradient(0, 0, 0, 240);
            forecastGrad.addColorStop(0, 'rgba(130, 155, 184, 0.35)');
            forecastGrad.addColorStop(0.6, 'rgba(201, 184, 217, 0.20)');
            forecastGrad.addColorStop(1, 'rgba(255, 255, 255, 0.0)');

            new Chart(ctxForecast, {
                type: 'line',
                data: {
                    labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4 (Projected)', 'Week 5 (Est)'],
                    datasets: [
                        {
                            label: 'Actual Freight Run Rate',
                            data: [18400, 21500, 22800, null, null],
                            borderColor: '#829BB8',
                            backgroundColor: forecastGrad,
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#829BB8',
                            pointBorderWidth: 2.5,
                            pointRadius: 5
                        },
                        {
                            label: '30-Day Projection',
                            data: [null, null, 22800, 23900, 24800],
                            borderColor: '#C9B8D9',
                            borderWidth: 3,
                            borderDash: [6, 6],
                            fill: false,
                            tension: 0.4,
                            pointBackgroundColor: '#FFFFFF',
                            pointBorderColor: '#C9B8D9',
                            pointBorderWidth: 2.5,
                            pointRadius: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            align: 'end',
                            labels: {
                                boxWidth: 12,
                                usePointStyle: true,
                                font: { size: 11, family: 'Inter', weight: 500 },
                                color: '#778096'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(37, 38, 58, 0.85)',
                            titleFont: { size: 12, family: 'Poppins' },
                            bodyFont: { size: 11, family: 'Inter' },
                            padding: 10,
                            cornerRadius: 12,
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': $' + context.raw.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255, 255, 255, 0.4)' },
                            ticks: { color: '#778096', font: { size: 11, family: 'Inter' } }
                        },
                        y: {
                            grid: { color: 'rgba(255, 255, 255, 0.4)' },
                            ticks: {
                                color: '#778096',
                                font: { size: 11, family: 'Inter' },
                                callback: function (val) { return '$' + (val / 1000) + 'k'; }
                            }
                        }
                    }
                }
            });
        }
    }

    // Auto-boot: Run immediately if DOM is ready, or on DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboard);
    } else {
        initDashboard();
    }

    // Secondary safety trigger once all assets, images and fonts finish loading
    window.addEventListener('load', function() {
        if (mapInstance) {
            mapInstance.invalidateSize(true);
        } else {
            initGlobalMap();
        }
    });
</script>
@endpush

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SASKEH CARGO — Your Cargo, Our Priority</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #FFFFFF; color: #1E293B; }
        h1, h2, h3, h4, .font-display { font-family: 'Poppins', sans-serif; }
        html { scroll-behavior: smooth; }
    </style>
</head>
<body class="antialiased">

<!-- Clean White Navbar -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <a href="{{ route('landing') }}">
            <x-brand-logo theme="light" />
        </a>

        <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-[#153E75]">
            <a href="#home" class="hover:text-[#C62828] transition">Home</a>
            <a href="#about" class="hover:text-[#C62828] transition">About</a>
            <a href="#services" class="hover:text-[#C62828] transition">Services</a>
            <a href="#tracking" class="hover:text-[#C62828] transition">Tracking</a>
            <a href="#contact" class="hover:text-[#C62828] transition">Contact</a>
        </nav>

        <div class="flex items-center gap-2.5">
            @auth
                <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="px-4 py-2 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white text-sm font-semibold transition shadow-sm">
                    Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-[#153E75] hover:bg-[#0F2E59] text-white text-sm font-semibold transition">
                    Login
                </a>
                <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white text-sm font-semibold transition shadow-sm">
                    Register
                </a>
            @endauth
        </div>
    </div>
</header>

<!-- Hero Section -->
<section id="home" class="relative overflow-hidden bg-gradient-to-br from-[#153E75] via-[#153E75] to-[#1D4E91] text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-7 space-y-6">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold tracking-wide text-[#EAF2FB]">
                <span class="w-2 h-2 rounded-full bg-[#C62828]"></span>
                GLOBAL SHIPMENT VISIBILITY & TELEMETRY
            </span>

            <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight">
                Your Cargo, <span class="text-[#EAF2FB] underline decoration-[#C62828] decoration-4 underline-offset-8">Our Priority</span>
            </h1>

            <p class="text-base sm:text-lg text-blue-100 max-w-2xl leading-relaxed">
                SASKEH CARGO delivers end-to-end international freight management, automated ETA delay intelligence, live OpenStreetMap route telemetry, and instant exception visibility for logistics teams and shippers.
            </p>

            <!-- Shipment Search Box -->
            <div id="tracking" class="bg-white rounded-2xl p-3 sm:p-4 shadow-xl border border-white/20 max-w-2xl">
                <form action="{{ route('public.track') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5">
                    <div class="flex-1 flex items-center bg-[#F5F7FA] border border-slate-200 rounded-xl px-3.5 py-2.5">
                        <i data-lucide="search" class="w-5 h-5 text-[#153E75] mr-2.5 shrink-0"></i>
                        <input type="text" name="shipment_number" required placeholder="Enter tracking number (e.g. SKH-2026-1001)"
                               class="w-full bg-transparent text-slate-800 placeholder-slate-400 text-sm font-medium focus:outline-none">
                    </div>
                    <button type="submit" class="px-6 py-3 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white font-semibold text-sm inline-flex items-center justify-center gap-2 transition shrink-0">
                        <i data-lucide="radar" class="w-4 h-4"></i>
                        <span>Track Shipment</span>
                    </button>
                </form>
                @if($sampleNumbers->isNotEmpty())
                    <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-[#64748B]">
                        <span class="font-medium">Try tracking:</span>
                        @foreach($sampleNumbers as $num)
                            <a href="{{ route('public.track', ['shipment_number' => $num]) }}" class="px-2.5 py-0.5 rounded-lg bg-[#EAF2FB] text-[#153E75] font-semibold hover:bg-blue-100 transition">
                                {{ $num }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Visual Card -->
        <div class="lg:col-span-5">
            <div class="bg-white text-slate-800 rounded-2xl p-6 shadow-2xl border border-white/20 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Live Platform Pulse</p>
                        <h3 class="text-lg font-bold text-[#153E75]">Global Operations Snapshot</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#EAF2FB] text-[#153E75] text-xs font-bold">LIVE DB</span>
                </div>

                <div class="grid grid-cols-2 gap-3.5">
                    <div class="p-4 rounded-xl bg-[#EAF2FB]">
                        <div class="text-xs font-medium text-[#64748B]">Total Shipments</div>
                        <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ number_format($totalShipments) }}</div>
                    </div>
                    <div class="p-4 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-xs font-medium text-[#64748B]">Active In Transit</div>
                        <div class="text-2xl font-extrabold text-[#C62828] mt-1">{{ number_format($inTransitCount) }}</div>
                    </div>
                    <div class="p-4 rounded-xl bg-[#F5F7FA] border border-slate-200">
                        <div class="text-xs font-medium text-[#64748B]">Delivered Safe</div>
                        <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ number_format($deliveredCount) }}</div>
                    </div>
                    <div class="p-4 rounded-xl bg-[#EAF2FB]">
                        <div class="text-xs font-medium text-[#64748B]">On-Time Rate</div>
                        <div class="text-2xl font-extrabold text-[#153E75] mt-1">{{ $onTimeRate }}%</div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 text-xs text-[#64748B]">
                    <span class="inline-flex items-center gap-1.5"><i data-lucide="globe" class="w-4 h-4 text-[#153E75]"></i> {{ $locationsCount }} Global Hubs</span>
                    <span class="inline-flex items-center gap-1.5"><i data-lucide="ship" class="w-4 h-4 text-[#C62828]"></i> {{ $carriersCount }} Active Carriers</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section id="services" class="py-16 lg:py-20 bg-[#F5F7FA]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-[#C62828]">Cargo Services</span>
            <h2 class="text-3xl font-bold text-[#153E75] mt-2">Comprehensive Multimodal Freight Solutions</h2>
            <p class="text-[#64748B] mt-3 text-sm sm:text-base">Tailored ocean, air, and land logistics backed by deterministic tracking and exception workflows.</p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach([
                ['icon' => 'ship', 'title' => 'Ocean Freight', 'desc' => 'Full container (FCL) and consolidated sea cargo across major maritime ports worldwide.'],
                ['icon' => 'plane', 'title' => 'Air Cargo Express', 'desc' => 'Priority temperature-controlled and time-critical air freight with rapid customs handling.'],
                ['icon' => 'truck', 'title' => 'Land Haulage', 'desc' => 'Dedicated cross-border and domestic tollway trucking fleets with GPS waypoint logging.'],
                ['icon' => 'shield-alert', 'title' => 'Exception Control', 'desc' => 'Proactive detection of customs holds, weather delays, and port congestion with ETA scoring.'],
            ] as $service)
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="w-12 h-12 rounded-xl bg-[#EAF2FB] text-[#153E75] flex items-center justify-center mb-4">
                        <i data-lucide="{{ $service['icon'] }}" class="w-6 h-6"></i>
                    </div>
                    <h3 class="text-lg font-bold text-[#153E75]">{{ $service['title'] }}</h3>
                    <p class="text-sm text-[#64748B] mt-2 leading-relaxed">{{ $service['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- About & Advantages Section -->
<section id="about" class="py-16 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-5">
            <span class="text-xs font-bold uppercase tracking-widest text-[#C62828]">Why SASKEH CARGO</span>
            <h2 class="text-3xl font-bold text-[#153E75]">Built for Real-Time Operational Clarity</h2>
            <p class="text-[#64748B] leading-relaxed">
                Modern supply chains cannot rely on fragmented spreadsheets. SASKEH CARGO centralizes lifecycle validation, chronological tracking events, OpenStreetMap routing, and weather telemetry into one cohesive platform.
            </p>
            <div class="grid sm:grid-cols-2 gap-4 pt-2">
                <div class="p-4 rounded-xl bg-[#EAF2FB]">
                    <div class="font-bold text-[#153E75] text-sm">Strict Lifecycle Control</div>
                    <p class="text-xs text-[#64748B] mt-1">CREATED → BOOKED → PICKED UP → IN TRANSIT → DELIVERED enforced on the server.</p>
                </div>
                <div class="p-4 rounded-xl bg-[#EAF2FB]">
                    <div class="font-bold text-[#153E75] text-sm">Configurable ETA Rules</div>
                    <p class="text-xs text-[#64748B] mt-1">Automatic LOW, MEDIUM, and HIGH delay severity classification.</p>
                </div>
                <div class="p-4 rounded-xl bg-[#EAF2FB]">
                    <div class="font-bold text-[#153E75] text-sm">Interactive Route Maps</div>
                    <p class="text-xs text-[#64748B] mt-1">Origin, destination, and waypoint markers powered by Leaflet.js & OSM.</p>
                </div>
                <div class="p-4 rounded-xl bg-[#EAF2FB]">
                    <div class="font-bold text-[#153E75] text-sm">Role-Based Security</div>
                    <p class="text-xs text-[#64748B] mt-1">Dedicated portals and REST API access for Admin, Operator, and Customer.</p>
                </div>
            </div>
        </div>

        <div id="contact" class="bg-[#153E75] text-white rounded-2xl p-8 shadow-xl space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-blue-200">Global Desk</span>
                <h3 class="text-2xl font-bold mt-1">Contact SASKEH CARGO</h3>
                <p class="text-sm text-blue-100 mt-2">Need custom freight routing, API onboarding, or shipment assistance?</p>
            </div>
            <div class="space-y-3 text-sm">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center"><i data-lucide="mail" class="w-4 h-4"></i></div>
                    <span>operations@saskehcargo.com</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center"><i data-lucide="phone" class="w-4 h-4"></i></div>
                    <span>+62 21 5088 9400 (24/7 Control Tower)</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-white/10 flex items-center justify-center"><i data-lucide="map-pin" class="w-4 h-4"></i></div>
                    <span>Tanjung Priok Maritime Logistics District, Jakarta, Indonesia</span>
                </div>
            </div>
            <div class="pt-2 flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white text-sm font-semibold transition">
                    Access Portal
                </a>
                <a href="{{ route('public.track') }}" class="px-5 py-2.5 rounded-xl bg-white text-[#153E75] hover:bg-[#EAF2FB] text-sm font-semibold transition">
                    Track a Shipment
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-[#153E75] text-blue-100 border-t-4 border-[#C62828]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col sm:flex-row items-center justify-between gap-4">
        <x-brand-logo theme="dark" size="sm" />
        <p class="text-xs text-blue-200 text-center">
            &copy; {{ date('Y') }} SASKEH CARGO Global Shipment Management & Tracking Platform. All rights reserved.
        </p>
        <div class="flex items-center gap-4 text-xs">
            <a href="{{ route('public.track') }}" class="hover:text-white">Tracking</a>
            <a href="{{ route('login') }}" class="hover:text-white">Login</a>
            <a href="{{ route('register') }}" class="hover:text-white">Register</a>
        </div>
    </div>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
</body>
</html>

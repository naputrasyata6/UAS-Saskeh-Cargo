<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SASKEH CARGO — Global Shipment Management & Tracking')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        saskeh: {
                            red: '#C62828',
                            redHover: '#A81F1F',
                            navy: '#153E75',
                            navyDark: '#0F2E59',
                            lightBlue: '#EAF2FB',
                            bg: '#F5F7FA',
                            muted: '#64748B',
                        }
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}" />
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F5F7FA; color: #1E293B; }
        h1, h2, h3, h4, .font-display { font-family: 'Poppins', sans-serif; }
        .card-clean {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(21, 62, 117, 0.05);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }
        .btn-primary {
            background-color: #C62828;
            color: #FFFFFF;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }
        .btn-primary:hover { background-color: #A81F1F; }
        .btn-secondary {
            background-color: #153E75;
            color: #FFFFFF;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }
        .btn-secondary:hover { background-color: #0F2E59; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-[#F5F7FA]">
@php
    $authUser = auth()->user();
    $unreadCount = $authUser ? \App\Models\Notification::where('user_id', $authUser->id)->where('is_read', false)->count() : 0;
@endphp

<div class="min-h-screen flex">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" onclick="toggleSidebar(false)" class="fixed inset-0 bg-[#153E75]/40 z-30 hidden lg:hidden"></div>

    <!-- Navy Sidebar -->
    <aside id="app-sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 bg-[#153E75] text-white flex flex-col justify-between transition-transform duration-200 -translate-x-full lg:translate-x-0 shrink-0 shadow-xl">
        <div>
            <div class="px-5 py-5 border-b border-white/10 flex items-center justify-between">
                <a href="{{ route('landing') }}">
                    <x-brand-logo theme="dark" />
                </a>
                <button onclick="toggleSidebar(false)" class="lg:hidden text-white/80 hover:text-white p-1" aria-label="Close sidebar">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <nav class="p-3.5 space-y-1 text-sm overflow-y-auto max-h-[calc(100vh-170px)]">
                @php
                    $dashRoute = $authUser?->dashboardRouteName() ?? 'dashboard';
                    $navLink = fn (bool $active) => $active
                        ? 'bg-[#C62828] text-white shadow-sm font-semibold'
                        : 'text-blue-100 hover:bg-white/10 hover:text-white font-medium';
                @endphp

                <a href="{{ route($dashRoute) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('*.dashboard', 'dashboard')) }}">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('shipments.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('shipments.*')) }}">
                    <i data-lucide="package" class="w-4 h-4"></i>
                    <span>Shipments</span>
                </a>

                <a href="{{ route('tracking.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('tracking.*')) }}">
                    <i data-lucide="route" class="w-4 h-4"></i>
                    <span>Shipment Tracking</span>
                </a>

                <a href="{{ route('map.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('map.*')) }}">
                    <i data-lucide="map-pin" class="w-4 h-4"></i>
                    <span>Tracking Map</span>
                </a>

                <a href="{{ route('exceptions.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('exceptions.*')) }}">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                    <span>Exceptions</span>
                </a>

                @if($authUser && $authUser->isOperator())
                    <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-blue-200/70">
                        Operations & Master
                    </div>
                    <a href="{{ route('carriers.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('carriers.*')) }}">
                        <i data-lucide="ship" class="w-4 h-4"></i>
                        <span>Carriers</span>
                    </a>
                    <a href="{{ route('locations.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('locations.*')) }}">
                        <i data-lucide="globe" class="w-4 h-4"></i>
                        <span>Locations</span>
                    </a>
                @endif

                @if($authUser && $authUser->isAdmin())
                    <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-blue-200/70">
                        Administration
                    </div>
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('users.*')) }}">
                        <i data-lucide="users" class="w-4 h-4"></i>
                        <span>Users</span>
                    </a>
                    <a href="{{ route('audit-logs.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('audit-logs.*')) }}">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Audit Logs</span>
                    </a>
                @endif

                <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition {{ $navLink(request()->routeIs('notifications.*')) }}">
                    <span class="flex items-center gap-3">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        <span>Notifications</span>
                    </span>
                    @if($unreadCount > 0)
                        <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-[#C62828] text-white">{{ $unreadCount }}</span>
                    @endif
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-white/10">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-full bg-[#EAF2FB] text-[#153E75] font-bold flex items-center justify-center text-sm shrink-0">
                    {{ strtoupper(substr($authUser?->name ?? 'U', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-white truncate">{{ $authUser?->name }}</div>
                    <div class="text-xs text-blue-200 uppercase tracking-wider">{{ $authUser?->role }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-white/10 hover:bg-[#C62828] text-white text-xs font-semibold transition">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Clean White Navbar -->
        <header class="sticky top-0 z-20 bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar(true)" class="lg:hidden p-2 rounded-lg text-[#153E75] hover:bg-[#EAF2FB]" aria-label="Open menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-[#153E75]">@yield('page-title', 'Operations Center')</h1>
                    <p class="text-xs text-[#64748B] hidden sm:block">@yield('page-subtitle', 'SASKEH CARGO Global Shipment Visibility')</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <form action="{{ route('tracking.index') }}" method="GET" class="hidden md:flex items-center bg-[#F5F7FA] border border-slate-200 rounded-xl px-3 py-1.5">
                    <i data-lucide="search" class="w-4 h-4 text-[#64748B] mr-2"></i>
                    <input type="text" name="shipment_number" placeholder="Track SKH-2026-..." class="bg-transparent text-sm text-slate-700 focus:outline-none w-40 lg:w-52">
                </form>

                <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-xl bg-[#EAF2FB] text-[#153E75] hover:bg-blue-100 transition" title="Notifications">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    @if($unreadCount > 0)
                        <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#C62828] text-white text-[10px] font-bold flex items-center justify-center">{{ $unreadCount }}</span>
                    @endif
                </a>

                @if($authUser && $authUser->isOperator())
                    <a href="{{ route('shipments.create') }}" class="btn-primary px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold inline-flex items-center gap-1.5 shadow-sm">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">New Shipment</span>
                    </a>
                @endif
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            @if(session('success'))
                <div class="mb-5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-[#C62828] text-sm flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-[#C62828] text-sm">
                    <div class="font-semibold mb-1">Please review the following errors:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    function toggleSidebar(open) {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    }
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
@stack('scripts')
</body>
</html>

<header class="bg-white/85 backdrop-blur-md border-b border-pink-100 sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <!-- Brand / Logo Toko Buket -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 text-slate-800 font-extrabold text-xl tracking-tight group">
                    <span class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-pink-400 via-rose-300 to-purple-300 flex items-center justify-center text-white text-xl shadow-md shadow-pink-200 transform group-hover:scale-105 transition duration-200">
                        🌸
                    </span>
                    <div class="flex flex-col">
                        <span class="font-display font-bold text-lg text-slate-800 leading-tight">Pastel<span class="text-pink-500">Bloom</span></span>
                        <span class="text-[10px] text-pink-400 font-semibold tracking-wider uppercase">Studio Florist &amp; Gift</span>
                    </div>
                </a>
                <span class="text-[11px] bg-pink-50 text-pink-700 px-2.5 py-0.5 rounded-full border border-pink-200 hidden xl:inline font-medium">
                    Bunga 🌸 &bull; Snack 🍫 &bull; Uang 💸 &bull; Boneka 🧸
                </span>
            </div>

            <!-- Navigation Links -->
            @auth
            <nav class="hidden md:flex items-center space-x-1 text-xs font-semibold">
                <a href="{{ route('dashboard') }}" 
                   class="px-3 py-2 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-pink-100 text-pink-700 font-bold' : 'text-slate-600 hover:bg-pink-50 hover:text-pink-600' }}">
                    Dashboard
                </a>

                <a href="{{ route('products.index') }}" 
                   class="px-3 py-2 rounded-xl transition {{ request()->routeIs('products.*') ? 'bg-pink-100 text-pink-700 font-bold' : 'text-slate-600 hover:bg-pink-50 hover:text-pink-600' }}">
                    Katalog Buket
                </a>

                <!-- Modul Transaksi Penjualan (Slide 6 & 13) -->
                <a href="{{ route('sales.index') }}" 
                   class="px-3 py-2 rounded-xl transition {{ request()->routeIs('sales.*') ? 'bg-rose-100 text-rose-700 font-bold' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-600' }}">
                    Penjualan 🎀
                </a>

                <!-- Modul Transaksi Pembelian / Stok Masuk (Slide 6 & 13) -->
                <a href="{{ route('purchases.index') }}" 
                   class="px-3 py-2 rounded-xl transition {{ request()->routeIs('purchases.*') ? 'bg-emerald-100 text-emerald-700 font-bold' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-600' }}">
                    Pembelian 📦
                </a>

                <!-- Dropdown Mutasi Log Stok -->
                <div class="relative group">
                    <button type="button" class="px-3 py-2 rounded-xl text-slate-600 hover:bg-pink-50 hover:text-pink-600 flex items-center space-x-1 transition {{ request()->routeIs('stock.*') ? 'bg-pink-100 text-pink-700 font-bold' : '' }}">
                        <span>Mutasi</span>
                        <svg class="w-3.5 h-3.5 ml-0.5 text-pink-400 group-hover:rotate-180 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="absolute left-0 mt-1 w-48 bg-white text-slate-800 rounded-2xl shadow-xl border border-pink-100 py-1.5 hidden group-hover:block transition z-50">
                        <a href="{{ route('stock.in') }}" class="block px-4 py-2 text-xs hover:bg-emerald-50 text-emerald-700 font-medium">
                            + Catat Buket Masuk
                        </a>
                        <a href="{{ route('stock.out') }}" class="block px-4 py-2 text-xs hover:bg-rose-50 text-rose-700 font-medium">
                            - Catat Buket Keluar
                        </a>
                        <div class="border-t border-pink-50 my-1"></div>
                        <a href="{{ route('stock.movements') }}" class="block px-4 py-2 text-xs hover:bg-slate-50 text-slate-600 font-medium">
                            📋 Log Pergerakan
                        </a>
                    </div>
                </div>

                @if(auth()->user()->isAdmin())
                <a href="{{ route('reports.index') }}" 
                   class="px-3 py-2 rounded-xl transition {{ request()->routeIs('reports.*') ? 'bg-purple-100 text-purple-700 font-bold' : 'text-slate-600 hover:bg-purple-50 hover:text-purple-600' }}">
                    Laporan 📊
                </a>
                @endif

                <!-- Dropdown Khusus Admin / Owner -->
                @if(auth()->user()->isAdmin())
                <div class="relative group">
                    <button type="button" class="px-3 py-2 rounded-xl text-purple-700 bg-purple-50/70 hover:bg-purple-100 flex items-center space-x-1 transition font-bold {{ request()->routeIs('categories.*') || request()->routeIs('suppliers.*') || request()->routeIs('users.*') || request()->routeIs('raw-materials.*') ? 'ring-2 ring-purple-300' : '' }}">
                        <span>⚙️ Kelola</span>
                        <svg class="w-3.5 h-3.5 ml-0.5 text-purple-500 group-hover:rotate-180 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="absolute right-0 mt-1 w-52 bg-white text-slate-800 rounded-2xl shadow-xl border border-purple-100 py-1.5 hidden group-hover:block transition z-50">
                        <div class="px-3 py-1 text-[10px] uppercase font-bold text-purple-400 tracking-wider">Master Data</div>
                        <a href="{{ route('categories.index') }}" class="block px-4 py-2 text-xs hover:bg-purple-50 text-slate-700 font-medium">
                            🏷️ Kategori Buket
                        </a>
                        <a href="{{ route('suppliers.index') }}" class="block px-4 py-2 text-xs hover:bg-purple-50 text-slate-700 font-medium">
                            🚚 Supplier Bahan
                        </a>
                        <a href="{{ route('raw-materials.index') }}" class="block px-4 py-2 text-xs hover:bg-purple-50 text-slate-700 font-medium">
                            🎀 Bahan Baku Studio
                        </a>
                        <div class="border-t border-purple-50 my-1"></div>
                        <div class="px-3 py-1 text-[10px] uppercase font-bold text-purple-400 tracking-wider">Akses Pengguna</div>
                        <a href="{{ route('users.index') }}" class="block px-4 py-2 text-xs hover:bg-purple-50 text-purple-700 font-semibold">
                            👥 Kelola Florist &amp; Role
                        </a>
                    </div>
                </div>
                @endif
            </nav>

            <!-- User Profile & Logout -->
            <div class="flex items-center space-x-3">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-bold text-slate-700">
                        {{ auth()->user()->profile->full_name ?? auth()->user()->name }}
                    </div>
                    <span class="inline-block px-2 py-0.5 text-[9px] rounded-full font-bold {{ auth()->user()->isAdmin() ? 'bg-purple-100 text-purple-700 border border-purple-200' : 'bg-pink-100 text-pink-700 border border-pink-200' }}">
                        {{ auth()->user()->isAdmin() ? '👑 OWNER / ADMIN' : '✂️ FLORIST STAFF' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" 
                            title="Keluar dari sistem" 
                            class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition flex items-center text-xs font-semibold">
                        <svg class="w-4 h-4 sm:mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span class="hidden sm:inline">Logout</span>
                    </button>
                </form>
            </div>
            @else
            <div>
                <a href="{{ route('login') }}" class="bg-pink-500 hover:bg-pink-600 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-md shadow-pink-200 transition">
                    Login Florist
                </a>
            </div>
            @endauth
        </div>
    </div>
</header>

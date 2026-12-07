<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — SASKEH CARGO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-display { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#153E75] flex flex-col items-center justify-center p-4 sm:p-6">

<div class="w-full max-w-md space-y-6">
    <div class="text-center">
        <a href="{{ route('landing') }}" class="inline-block">
            <x-brand-logo theme="dark" size="lg" />
        </a>
    </div>

    <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-2xl border border-white/20">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-[#153E75]">Sign In to Portal</h1>
            <p class="text-sm text-[#64748B] mt-1">Access your SASKEH CARGO shipment control center.</p>
        </div>

        @if(session('info'))
            <div class="mb-4 px-4 py-3 rounded-xl bg-[#EAF2FB] text-[#153E75] text-xs font-medium">{{ session('info') }}</div>
        @endif

        @if($errors->any())
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-[#C62828] text-xs">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form id="login-form" method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1.5">Email Address</label>
                <input id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@saskehcargo.com"
                       class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#153E75]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1.5">Password</label>
                <input id="login-password" type="password" name="password" required placeholder="••••••••"
                       class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#153E75]">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-[#64748B]">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#153E75]">
                    <span>Remember me</span>
                </label>
                <a href="{{ route('public.track') }}" class="text-[#153E75] font-semibold hover:text-[#C62828]">Public Tracking</a>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white font-semibold text-sm transition shadow-sm">
                Sign In
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100">
            <p class="text-xs font-semibold text-[#64748B] uppercase tracking-wider mb-2.5 text-center">Quick Demo Access</p>
            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="quickDemoLogin('admin@saskehcargo.com')" class="text-center py-2 px-2 rounded-xl bg-[#EAF2FB] hover:bg-blue-100 text-[#153E75] text-xs font-semibold transition">Admin</button>
                <button type="button" onclick="quickDemoLogin('operator@saskehcargo.com')" class="text-center py-2 px-2 rounded-xl bg-[#EAF2FB] hover:bg-blue-100 text-[#153E75] text-xs font-semibold transition">Operator</button>
                <button type="button" onclick="quickDemoLogin('customer@saskehcargo.com')" class="text-center py-2 px-2 rounded-xl bg-[#EAF2FB] hover:bg-blue-100 text-[#153E75] text-xs font-semibold transition">Customer</button>
            </div>
        </div>

        <p class="text-center text-xs text-[#64748B] mt-5">
            New shipper? <a href="{{ route('register') }}" class="text-[#C62828] font-semibold hover:underline">Create an account</a>
        </p>
    </div>
</div>

<script>
    function quickDemoLogin(email) {
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = 'password';
        document.getElementById('login-form').submit();
    }
    if (window.lucide) lucide.createIcons();
</script>
</body>
</html>

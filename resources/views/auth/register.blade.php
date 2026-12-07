<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — SASKEH CARGO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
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
            <h1 class="text-2xl font-bold text-[#153E75]">Create Customer Account</h1>
            <p class="text-sm text-[#64748B] mt-1">Track your cargo shipments and receive delay alerts.</p>
        </div>

        @if($errors->any())
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-[#C62828] text-xs space-y-0.5">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1">Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Elena Rostova"
                       class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm focus:outline-none focus:border-[#153E75]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="name@company.com"
                       class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm focus:outline-none focus:border-[#153E75]">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1">Company</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="NovaTech Ltd."
                           class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm focus:outline-none focus:border-[#153E75]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+62 812..."
                           class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm focus:outline-none focus:border-[#153E75]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1">Password (min 8 chars)</label>
                <input type="password" name="password" required
                       class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm focus:outline-none focus:border-[#153E75]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] uppercase tracking-wider mb-1">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                       class="w-full px-4 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm focus:outline-none focus:border-[#153E75]">
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-[#C62828] hover:bg-[#A81F1F] text-white font-semibold text-sm transition shadow-sm">
                Create Account
            </button>
        </form>

        <p class="text-center text-xs text-[#64748B] mt-5">
            Already registered? <a href="{{ route('login') }}" class="text-[#153E75] font-semibold hover:text-[#C62828]">Sign in</a>
        </p>
    </div>
</div>
</body>
</html>

@props(['theme' => 'light', 'size' => 'md'])

@php
    $isDark = $theme === 'dark';
    $titleColor = $isDark ? 'text-white' : 'text-[#153E75]';
    $subColor = $isDark ? 'text-blue-200' : 'text-[#64748B]';
    $dim = $size === 'lg' ? 'w-11 h-11' : ($size === 'sm' ? 'w-8 h-8' : 'w-9 h-9');
@endphp

<div class="inline-flex items-center gap-2.5 select-none">
    <div class="{{ $dim }} rounded-xl bg-[#153E75] flex items-center justify-center shadow-sm border border-white/15 relative overflow-hidden shrink-0">
        <svg viewBox="0 0 40 40" class="w-full h-full p-1.5" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect x="4" y="13" width="24" height="17" rx="3" fill="#FFFFFF" fill-opacity="0.16" stroke="#FFFFFF" stroke-width="2"/>
            <path d="M10 17V26M16 17V26M22 17V26" stroke="#EAF2FB" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M22 10L34 10L29 5M34 10L29 15" stroke="#C62828" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="31" cy="27" r="4.5" fill="#C62828" stroke="#FFFFFF" stroke-width="1.8"/>
        </svg>
    </div>
    <div class="leading-tight">
        <div class="font-display font-extrabold tracking-tight text-base sm:text-lg {{ $titleColor }}">
            SASKEH <span class="text-[#C62828]">CARGO</span>
        </div>
        <div class="text-[10px] font-medium uppercase tracking-widest {{ $subColor }}">
            Global Tracking
        </div>
    </div>
</div>

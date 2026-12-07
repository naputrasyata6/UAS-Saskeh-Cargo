@props(['status'])

@php
    $classes = match($status) {
        'DELIVERED', 'RESOLVED', 'Active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'IN_TRANSIT', 'PICKED_UP', 'BOOKED', 'INVESTIGATING' => 'bg-[#EAF2FB] text-[#153E75] border-blue-200',
        'DELAYED', 'MEDIUM' => 'bg-amber-50 text-amber-800 border-amber-200',
        'EXCEPTION', 'OPEN', 'HIGH', 'DAMAGED' => 'bg-red-50 text-[#C62828] border-red-200',
        'LOW', 'CREATED' => 'bg-slate-100 text-[#153E75] border-slate-200',
        'CANCELLED', 'Inactive' => 'bg-slate-100 text-[#64748B] border-slate-200',
        default => 'bg-[#EAF2FB] text-[#153E75] border-blue-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$classes}"]) }}>
    {{ str_replace('_', ' ', $status) }}
</span>

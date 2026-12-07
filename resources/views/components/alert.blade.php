@props(['type' => 'info'])

@php
    $typeClasses = [
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'error'   => 'bg-rose-50 border-rose-200 text-rose-800',
        'danger'  => 'bg-rose-50 border-rose-200 text-rose-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
        'info'    => 'bg-purple-50 border-purple-200 text-purple-800',
    ][$type] ?? 'bg-pink-50 border-pink-200 text-pink-800';

    $icons = [
        'success' => '🌸',
        'error'   => '⚠️',
        'danger'  => '⚠️',
        'warning' => '🔔',
        'info'    => '✨',
    ][$type] ?? '🌸';
@endphp

<div {{ $attributes->merge(['class' => "alert alert-{$type} border rounded-2xl p-4 mb-4 flex items-start space-x-3 shadow-sm {$typeClasses} transition duration-200"]) }} role="alert">
    <span class="text-xl flex-shrink-0">{{ $icons }}</span>
    <div class="text-xs sm:text-sm font-medium leading-relaxed flex-1">
        {{ $slot }}
    </div>
</div>

@extends('layouts.app')

@section('title', 'Notifications — SASKEH CARGO')
@section('page-title', 'In-App Notifications')
@section('page-subtitle', 'Status updates, ETA delay warnings, and exception alerts')

@section('content')
<div class="max-w-4xl card-clean p-6">
    <div class="flex items-center justify-between mb-5">
        <h2 class="text-base font-bold text-[#153E75]">Notification Feed</h2>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn-secondary px-3.5 py-2 rounded-xl text-xs font-semibold">Mark All as Read</button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $n)
            <div class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $n->is_read ? 'bg-[#F5F7FA] border-slate-200' : 'bg-[#EAF2FB] border-blue-200' }}">
                <div>
                    <div class="flex items-center gap-2">
                        @if(!$n->is_read)
                            <span class="w-2 h-2 rounded-full bg-[#C62828]"></span>
                        @endif
                        <span class="font-bold text-sm text-[#153E75]">{{ $n->title }}</span>
                        <span class="text-[11px] uppercase px-2 py-0.5 rounded-full bg-white text-[#64748B] border border-slate-200">{{ $n->type }}</span>
                    </div>
                    <p class="text-xs text-slate-700 mt-1">{{ $n->message }}</p>
                    <div class="text-[11px] text-[#64748B] mt-1">
                        {{ $n->created_at?->format('M d, Y H:i') }}
                        @if($n->shipment)
                            · <a href="{{ route('shipments.show', $n->shipment) }}" class="text-[#153E75] font-semibold hover:text-[#C62828]">View {{ $n->shipment->shipment_number }}</a>
                        @endif
                    </div>
                </div>
                @if(!$n->is_read)
                    <form method="POST" action="{{ route('notifications.read', $n) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-[#153E75] hover:bg-slate-50">Mark Read</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-sm text-[#64748B] py-6 text-center">You have no notifications.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection

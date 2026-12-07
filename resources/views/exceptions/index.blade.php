@extends('layouts.app')

@section('title', 'Exceptions — SASKEH CARGO')
@section('page-title', 'Exception Management')
@section('page-subtitle', 'Track and resolve customs holds, weather delays, port congestion, and cargo incidents')

@section('content')
<div class="space-y-6">
    @if(auth()->user()->isOperator() && $shipments->isNotEmpty())
        <div class="card-clean p-6">
            <h2 class="text-base font-bold text-[#C62828] mb-3">Report New Shipment Exception</h2>
            <form method="POST" action="{{ route('exceptions.store') }}" class="grid sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Shipment *</label>
                    <select name="shipment_id" required class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold">
                        @foreach($shipments as $s)
                            <option value="{{ $s->id }}">{{ $s->shipment_number }} ({{ $s->current_status }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Exception Type *</label>
                    <select name="exception_type" required class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold">
                        @foreach($exceptionTypes as $type)
                            <option value="{{ $type }}">{{ str_replace('_', ' ', $type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Severity *</label>
                    <select name="severity" required class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs font-semibold">
                        <option value="LOW">LOW</option>
                        <option value="MEDIUM" selected>MEDIUM</option>
                        <option value="HIGH">HIGH</option>
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Description *</label>
                    <input type="text" name="notes" required placeholder="Exception details..." class="w-full px-3 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                </div>
                <div class="sm:col-span-1">
                    <button type="submit" class="w-full btn-primary py-2 rounded-xl text-xs font-semibold">Log</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card-clean p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="text-base font-bold text-[#153E75]">Exception Log</h2>
            <form method="GET" action="{{ route('exceptions.index') }}" class="flex items-center gap-2">
                <select name="status" class="px-3 py-1.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                    <option value="">All Statuses</option>
                    @foreach(['OPEN', 'INVESTIGATING', 'RESOLVED'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary px-3 py-1.5 rounded-xl text-xs font-semibold">Filter</button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse($exceptions as $ex)
                <div class="p-4 rounded-xl border border-slate-200 bg-white flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="font-bold text-sm text-[#153E75] hover:text-[#C62828]">
                                {{ $ex->shipment?->shipment_number }}
                            </a>
                            <span class="text-xs font-semibold text-[#153E75]">{{ str_replace('_', ' ', $ex->exception_type) }}</span>
                            <x-status-badge :status="$ex->severity" />
                            <x-status-badge :status="$ex->status" />
                        </div>
                        <p class="text-xs text-slate-700">{{ $ex->notes }}</p>
                        @if($ex->resolution_notes)
                            <p class="text-xs text-emerald-700 font-medium">Resolution: {{ $ex->resolution_notes }}</p>
                        @endif
                        <div class="text-[11px] text-[#64748B]">
                            Detected: {{ $ex->detected_at?->format('M d, Y H:i') }}
                            @if($ex->resolved_at)
                                · Resolved: {{ $ex->resolved_at->format('M d, Y H:i') }}
                            @endif
                        </div>
                    </div>

                    @if(auth()->user()->isOperator() && $ex->status !== 'RESOLVED')
                        <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="resolution_notes" placeholder="Resolution note..." class="px-3 py-1.5 rounded-lg bg-[#F5F7FA] border border-slate-200 text-xs">
                            <select name="status" class="px-2.5 py-1.5 rounded-lg bg-[#EAF2FB] border border-blue-200 text-xs font-semibold text-[#153E75]">
                                <option value="OPEN" @selected($ex->status === 'OPEN')>OPEN</option>
                                <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <button type="submit" class="btn-primary px-3 py-1.5 rounded-lg text-xs font-semibold">Update</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-[#64748B] py-4 text-center">No shipment exceptions recorded.</p>
            @endforelse
        </div>

        <div class="mt-4">{{ $exceptions->links() }}</div>
    </div>
</div>
@endsection

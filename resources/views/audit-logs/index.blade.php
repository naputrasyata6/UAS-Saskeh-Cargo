@extends('layouts.app')

@section('title', 'Audit Logs — SASKEH CARGO')
@section('page-title', 'System Audit Trail')
@section('page-subtitle', 'Immutable record of user authentication, shipment mutations, and configuration changes')

@section('content')
<div class="space-y-6">
    <div class="card-clean p-5">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="text" name="action" value="{{ request('action') }}" placeholder="Filter action (e.g. CREATE_SHIPMENT)"
                   class="px-3.5 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs flex-1 min-w-[200px]">
            <select name="entity_type" class="px-3.5 py-2 rounded-xl bg-[#F5F7FA] border border-slate-200 text-xs">
                <option value="">All Entities</option>
                @foreach($entityTypes as $et)
                    <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ $et }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-secondary px-4 py-2 rounded-xl text-xs font-semibold">Filter</button>
            <a href="{{ route('audit-logs.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-semibold text-slate-700">Reset</a>
        </form>
    </div>

    <div class="card-clean p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-left text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Timestamp</th>
                        <th class="pb-3 font-semibold">Actor</th>
                        <th class="pb-3 font-semibold">Action</th>
                        <th class="pb-3 font-semibold">Entity</th>
                        <th class="pb-3 font-semibold">IP Address</th>
                        <th class="pb-3 font-semibold">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($logs as $log)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3 text-[#64748B] whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="py-3 font-semibold text-[#153E75]">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="py-3"><span class="px-2 py-0.5 rounded-lg bg-[#EAF2FB] text-[#153E75] font-bold">{{ $log->action }}</span></td>
                            <td class="py-3 text-slate-700">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                            <td class="py-3 font-mono text-[#64748B]">{{ $log->ip_address ?? '-' }}</td>
                            <td class="py-3 text-[#64748B] max-w-xs truncate">{{ $log->new_values ? json_encode($log->new_values) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection

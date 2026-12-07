@extends('layouts.app')

@section('title', 'Carriers — SASKEH CARGO')
@section('page-title', 'Carrier Management')
@section('page-subtitle', 'Global ocean, air, and road logistics carrier directory')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-[#153E75]">Partner Carriers</h2>
        </div>
        @can('manage-carriers')
            <a href="{{ route('carriers.create') }}" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="plus" class="w-4 h-4"></i> Add Carrier
            </a>
        @endcan
    </div>

    <div class="card-clean p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Carrier</th>
                        <th class="pb-3 font-semibold">Code / Mode</th>
                        <th class="pb-3 font-semibold">Contact</th>
                        <th class="pb-3 font-semibold">Shipments</th>
                        <th class="pb-3 font-semibold">Status</th>
                        <th class="pb-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($carriers as $c)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3.5 font-bold text-[#153E75]">
                                <a href="{{ route('carriers.show', $c) }}" class="hover:text-[#C62828]">{{ $c->name }}</a>
                                @if($c->website)
                                    <div class="text-[11px] font-normal text-[#64748B]">{{ $c->website }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded-lg bg-[#EAF2FB] text-[#153E75] font-bold">{{ $c->code }}</span>
                                <span class="ml-1 text-[#64748B]">{{ $c->type }}</span>
                            </td>
                            <td class="py-3.5 text-xs text-[#64748B]">
                                <div>{{ $c->contact_email ?? '-' }}</div>
                                <div>{{ $c->contact_phone ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 text-xs font-bold text-[#153E75]">{{ $c->shipments_count }}</td>
                            <td class="py-3.5"><x-status-badge :status="$c->status" /></td>
                            <td class="py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('carriers.show', $c) }}" class="px-2.5 py-1 rounded-lg bg-slate-100 text-[#153E75] text-xs font-semibold hover:bg-slate-200">View</a>
                                @can('manage-carriers')
                                    <a href="{{ route('carriers.edit', $c) }}" class="px-2.5 py-1 rounded-lg bg-[#EAF2FB] text-[#153E75] text-xs font-semibold">Edit</a>
                                    <form method="POST" action="{{ route('carriers.destroy', $c) }}" class="inline" onsubmit="return confirm('Delete carrier {{ $c->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-[#C62828] text-xs font-semibold">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $carriers->links() }}</div>
    </div>
</div>
@endsection

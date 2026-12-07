@extends('layouts.app')

@section('title', 'Locations — SASKEH CARGO')
@section('page-title', 'Location & Hub Management')
@section('page-subtitle', 'Global ports, airports, and logistics hubs with coordinates')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-[#153E75]">Global Freight Hubs</h2>
        @can('manage-locations')
            <a href="{{ route('locations.create') }}" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5">
                <i data-lucide="plus" class="w-4 h-4"></i> Add Location
            </a>
        @endcan
    </div>

    <div class="card-clean p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Location Name</th>
                        <th class="pb-3 font-semibold">Code / Type</th>
                        <th class="pb-3 font-semibold">City, Country</th>
                        <th class="pb-3 font-semibold">Coordinates (Lat, Lng)</th>
                        @can('manage-locations')
                            <th class="pb-3 font-semibold text-right">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($locations as $loc)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3.5 font-bold text-[#153E75]">{{ $loc->name }}</td>
                            <td class="py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded-lg bg-[#EAF2FB] text-[#153E75] font-bold">{{ $loc->code }}</span>
                                <span class="ml-1 text-[#64748B]">{{ $loc->type }}</span>
                            </td>
                            <td class="py-3.5 text-xs text-slate-700">{{ $loc->city }}, {{ $loc->country }}</td>
                            <td class="py-3.5 text-xs font-mono text-[#64748B]">{{ number_format($loc->latitude, 5) }}, {{ number_format($loc->longitude, 5) }}</td>
                            @can('manage-locations')
                                <td class="py-3.5 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('locations.edit', $loc) }}" class="px-2.5 py-1 rounded-lg bg-[#EAF2FB] text-[#153E75] text-xs font-semibold">Edit</a>
                                    <form method="POST" action="{{ route('locations.destroy', $loc) }}" class="inline" onsubmit="return confirm('Delete location {{ $loc->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-[#C62828] text-xs font-semibold">Delete</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $locations->links() }}</div>
    </div>
</div>
@endsection

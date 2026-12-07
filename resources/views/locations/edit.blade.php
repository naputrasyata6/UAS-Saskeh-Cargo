@extends('layouts.app')

@section('title', 'Edit Location — SASKEH CARGO')
@section('page-title', 'Edit Location: ' . $location->name)
@section('page-subtitle', 'Update city, country, and geographic coordinates')

@section('content')
<div class="max-w-2xl card-clean p-6 sm:p-8">
    <form method="POST" action="{{ route('locations.update', $location) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Hub Name *</label>
                <input type="text" name="name" value="{{ old('name', $location->name) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Location Code *</label>
                <input type="text" name="code" value="{{ old('code', $location->code) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Type *</label>
                <select name="type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach(['Port', 'Airport', 'Warehouse', 'Distribution Center'] as $t)
                        <option value="{{ $t }}" @selected(old('type', $location->type) === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">City *</label>
                <input type="text" name="city" value="{{ old('city', $location->city) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Country *</label>
                <input type="text" name="country" value="{{ old('country', $location->country) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Address</label>
                <input type="text" name="address" value="{{ old('address', $location->address) }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Latitude *</label>
                <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $location->latitude) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Longitude *</label>
                <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $location->longitude) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('locations.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold">Update Location</button>
        </div>
    </form>
</div>
@endsection

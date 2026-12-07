@extends('layouts.app')

@section('title', 'Add Location — SASKEH CARGO')
@section('page-title', 'Add Location Hub')
@section('page-subtitle', 'Register port, airport, or warehouse with OpenStreetMap Geocoding lookup')

@section('content')
<div class="max-w-2xl space-y-6">
    <!-- External Geocoding Lookup Card -->
    <div class="card-clean p-5 bg-[#EAF2FB]/60 border-blue-200">
        <h2 class="text-sm font-bold text-[#153E75]">OpenStreetMap Geocoding Lookup (External API)</h2>
        <p class="text-xs text-[#64748B] mt-0.5 mb-3">Search a city or port to auto-fill City, Country, Latitude, and Longitude.</p>
        <div class="flex gap-2">
            <input id="geocode-query" type="text" placeholder="e.g. Port of Rotterdam, Netherlands"
                   class="flex-1 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm">
            <button type="button" onclick="lookupGeocode()" class="btn-secondary px-4 py-2 rounded-xl text-xs font-semibold">Lookup</button>
        </div>
        <div id="geocode-status" class="text-xs text-[#64748B] mt-2"></div>
        <div id="geocode-results" class="mt-2 space-y-1.5"></div>
    </div>

    <div class="card-clean p-6 sm:p-8">
        <form method="POST" action="{{ route('locations.store') }}" class="space-y-4">
            @csrf
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Hub Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Location Code *</label>
                    <input type="text" name="code" value="{{ old('code') }}" required placeholder="e.g. IDJKT" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Type *</label>
                    <select name="type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                        @foreach(['Port', 'Airport', 'Warehouse', 'Distribution Center'] as $t)
                            <option value="{{ $t }}" @selected(old('type') === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">City *</label>
                    <input id="loc-city" type="text" name="city" value="{{ old('city') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Country *</label>
                    <input id="loc-country" type="text" name="country" value="{{ old('country') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Address</label>
                    <input type="text" name="address" value="{{ old('address') }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Latitude *</label>
                    <input id="loc-lat" type="number" step="0.0000001" name="latitude" value="{{ old('latitude') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Longitude *</label>
                    <input id="loc-lng" type="number" step="0.0000001" name="longitude" value="{{ old('longitude') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('locations.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Cancel</a>
                <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold">Save Location</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function lookupGeocode() {
    const q = document.getElementById('geocode-query').value.trim();
    const statusEl = document.getElementById('geocode-status');
    const resultsEl = document.getElementById('geocode-results');
    if (!q) return;

    statusEl.textContent = 'Querying OpenStreetMap Nominatim...';
    resultsEl.innerHTML = '';

    try {
        const res = await fetch(`{{ route('locations.geocode') }}?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (!data.success || !data.results.length) {
            statusEl.textContent = data.error || 'No coordinates found.';
            return;
        }
        statusEl.textContent = 'Select a match to populate fields:';
        data.results.forEach(r => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'w-full text-left px-3 py-2 rounded-lg bg-white border border-slate-200 hover:border-[#153E75] text-xs';
            btn.textContent = `${r.display_name} (${r.latitude}, ${r.longitude})`;
            btn.onclick = () => {
                if (r.city) document.getElementById('loc-city').value = r.city;
                if (r.country) document.getElementById('loc-country').value = r.country;
                document.getElementById('loc-lat').value = r.latitude;
                document.getElementById('loc-lng').value = r.longitude;
                statusEl.textContent = 'Coordinates populated!';
            };
            resultsEl.appendChild(btn);
        });
    } catch (err) {
        statusEl.textContent = 'Geocoding service temporarily unavailable. Please enter coordinates manually.';
    }
}
</script>
@endpush

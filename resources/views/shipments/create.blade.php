@extends('layouts.app')

@section('title', 'Create Shipment — SASKEH CARGO')
@section('page-title', 'Create New Shipment')
@section('page-subtitle', 'Register cargo consignment and automated ETA monitoring')

@section('content')
<div class="max-w-4xl card-clean p-6 sm:p-8">
    <form method="POST" action="{{ route('shipments.store') }}" class="space-y-5">
        @csrf
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Shipment Number (Optional Auto-Gen)</label>
                <input type="text" name="shipment_number" value="{{ old('shipment_number') }}" placeholder="Leave blank to auto-generate SKH-2026-XXXX"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Customer *</label>
                <select name="customer_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">Select customer...</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }} ({{ $c->company_name ?? $c->email }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Carrier *</label>
                <select name="carrier_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">Select carrier...</option>
                    @foreach($carriers as $car)
                        <option value="{{ $car->id }}" @selected(old('carrier_id') == $car->id)>{{ $car->name }} ({{ $car->type }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Transport Mode *</label>
                <select name="transport_mode" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach(['Sea Freight', 'Air Freight', 'Land Transport', 'Multimodal'] as $mode)
                        <option value="{{ $mode }}" @selected(old('transport_mode') === $mode)>{{ $mode }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Assigned AIS Vessel (Optional — Sea Freight / Multimodal)</label>
                <select name="vessel_id" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">No AIS vessel assigned</option>
                    @foreach($vessels as $v)
                        <option value="{{ $v->id }}" @selected(old('vessel_id') == $v->id)>
                            {{ $v->name }} · MMSI {{ $v->mmsi }} ({{ $v->vessel_type }} · {{ strtoupper($v->freshnessStatus()) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Origin Location *</label>
                <select name="origin_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">Select origin...</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_id') == $loc->id)>{{ $loc->city }}, {{ $loc->country }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Destination Location *</label>
                <select name="destination_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">Select destination...</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_id') == $loc->id)>{{ $loc->city }}, {{ $loc->country }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Cargo Type *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="e.g. Industrial Electronics"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Packages *</label>
                    <input type="number" name="total_packages" value="{{ old('total_packages', 10) }}" min="1" required
                           class="w-full px-3 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Weight (kg) *</label>
                    <input type="number" step="0.01" name="total_weight" value="{{ old('total_weight', 500) }}" min="0.1" required
                           class="w-full px-3 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Volume (m³)</label>
                    <input type="number" step="0.01" name="total_volume" value="{{ old('total_volume') }}" min="0"
                           class="w-full px-3 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Expected Departure *</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Expected Arrival *</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', now()->addDays(5)->format('Y-m-d\TH:i')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Estimated Arrival (ETA)</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Shipping Cost (USD)</label>
                <input type="number" step="0.01" name="shipping_cost" value="{{ old('shipping_cost', 2500) }}" min="0"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-[#153E75] mb-1">Special Instructions</label>
            <textarea name="special_instructions" rows="3" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">{{ old('special_instructions') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('shipments.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold">Create Shipment</button>
        </div>
    </form>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Edit Shipment — SASKEH CARGO')
@section('page-title', 'Edit Shipment ' . $shipment->shipment_number)
@section('page-subtitle', 'Update shipment details, ETA, and validated lifecycle status')

@section('content')
<div class="max-w-4xl card-clean p-6 sm:p-8">
    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-5">
        @csrf
        @method('PUT')
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Customer *</label>
                <select name="customer_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('customer_id', $shipment->customer_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Carrier *</label>
                <select name="carrier_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach($carriers as $car)
                        <option value="{{ $car->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $car->id)>{{ $car->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Origin *</label>
                <select name="origin_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_id', $shipment->origin_id) == $loc->id)>{{ $loc->city }}, {{ $loc->country }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Destination *</label>
                <select name="destination_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_id', $shipment->destination_id) == $loc->id)>{{ $loc->city }}, {{ $loc->country }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Cargo Type *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Transport Mode *</label>
                <select name="transport_mode" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach(['Sea Freight', 'Air Freight', 'Land Transport', 'Multimodal'] as $mode)
                        <option value="{{ $mode }}" @selected(old('transport_mode', $shipment->transport_mode) === $mode)>{{ $mode }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Assigned AIS Vessel (Optional — Sea Freight / Multimodal)</label>
                <select name="vessel_id" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="">No AIS vessel assigned</option>
                    @foreach($vessels as $v)
                        <option value="{{ $v->id }}" @selected(old('vessel_id', $shipment->vessel_id) == $v->id)>
                            {{ $v->name }} · MMSI {{ $v->mmsi }} ({{ $v->vessel_type }} · {{ strtoupper($v->freshnessStatus()) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-3 gap-2 sm:col-span-2">
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Packages *</label>
                    <input type="number" name="total_packages" value="{{ old('total_packages', $shipment->total_packages) }}" min="1" required
                           class="w-full px-3 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Weight (kg) *</label>
                    <input type="number" step="0.01" name="total_weight" value="{{ old('total_weight', $shipment->total_weight) }}" min="0.1" required
                           class="w-full px-3 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#153E75] mb-1">Volume (m³)</label>
                    <input type="number" step="0.01" name="total_volume" value="{{ old('total_volume', $shipment->total_volume) }}" min="0"
                           class="w-full px-3 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Expected Departure *</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Expected Arrival *</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Estimated Arrival (ETA) *</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Current Status (Lifecycle Validated)</label>
                <select name="current_status" class="w-full px-3.5 py-2.5 rounded-xl bg-[#EAF2FB] border border-blue-200 text-sm font-semibold text-[#153E75]">
                    @foreach($allowedNextStatuses as $st)
                        <option value="{{ $st }}" @selected(old('current_status', $shipment->current_status) === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-[#153E75] mb-1">Delay Reason (if applicable)</label>
            <input type="text" name="delay_reason" value="{{ old('delay_reason', $shipment->delay_reason) }}"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
        </div>

        <div>
            <label class="block text-xs font-semibold text-[#153E75] mb-1">Special Instructions</label>
            <textarea name="special_instructions" rows="3" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">{{ old('special_instructions', $shipment->special_instructions) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold">Save Changes</button>
        </div>
    </form>
</div>
@endsection

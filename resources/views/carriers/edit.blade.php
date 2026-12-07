@extends('layouts.app')

@section('title', 'Edit Carrier — SASKEH CARGO')
@section('page-title', 'Edit Carrier: ' . $carrier->name)
@section('page-subtitle', 'Update carrier details and contact metadata')

@section('content')
<div class="max-w-2xl card-clean p-6 sm:p-8">
    <form method="POST" action="{{ route('carriers.update', $carrier) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Company Name *</label>
                <input type="text" name="name" value="{{ old('name', $carrier->name) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Carrier Code *</label>
                <input type="text" name="code" value="{{ old('code', $carrier->code) }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Type *</label>
                <select name="type" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    @foreach(['Ocean', 'Air', 'Road', 'Rail'] as $t)
                        <option value="{{ $t }}" @selected(old('type', $carrier->type) === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Status *</label>
                <select name="status" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="Active" @selected(old('status', $carrier->status) === 'Active')>Active</option>
                    <option value="Inactive" @selected(old('status', $carrier->status) === 'Inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Contact Email</label>
                <input type="email" name="contact_email" value="{{ old('contact_email', $carrier->contact_email) }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Contact Phone</label>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', $carrier->contact_phone) }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold text-[#153E75] mb-1">Website</label>
            <input type="url" name="website" value="{{ old('website', $carrier->website) }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('carriers.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold">Update Carrier</button>
        </div>
    </form>
</div>
@endsection

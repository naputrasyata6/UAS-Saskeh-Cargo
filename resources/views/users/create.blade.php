@extends('layouts.app')

@section('title', 'Add User — SASKEH CARGO')
@section('page-title', 'Create User Account')
@section('page-subtitle', 'Assign platform role and organization metadata')

@section('content')
<div class="max-w-2xl card-clean p-6 sm:p-8">
    <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
        @csrf
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Full Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Role *</label>
                <select name="role" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
                    <option value="customer">Customer</option>
                    <option value="operator">Logistics Operator</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Password (min 8) *</label>
                <input type="password" name="password" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Company Name</label>
                <input type="text" name="company_name" value="{{ old('company_name') }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#153E75] mb-1">Phone</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F5F7FA] border border-slate-200 text-sm">
            </div>
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <a href="{{ route('users.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold">Cancel</a>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-xl text-sm font-semibold">Create User</button>
        </div>
    </form>
</div>
@endsection

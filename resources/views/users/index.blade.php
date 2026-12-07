@extends('layouts.app')

@section('title', 'Users — SASKEH CARGO')
@section('page-title', 'User Management')
@section('page-subtitle', 'Manage Administrators, Logistics Operators, and Customers')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-[#153E75]">Registered Accounts</h2>
        <a href="{{ route('users.create') }}" class="btn-primary px-4 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5">
            <i data-lucide="user-plus" class="w-4 h-4"></i> Add User
        </a>
    </div>

    <div class="card-clean p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-[#64748B] border-b border-slate-200">
                        <th class="pb-3 font-semibold">Name & Company</th>
                        <th class="pb-3 font-semibold">Email</th>
                        <th class="pb-3 font-semibold">Role</th>
                        <th class="pb-3 font-semibold">Shipments</th>
                        <th class="pb-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-[#EAF2FB]/40 transition">
                            <td class="py-3.5">
                                <div class="font-bold text-[#153E75]">{{ $u->name }}</div>
                                <div class="text-xs text-[#64748B]">{{ $u->company_name ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 text-xs text-slate-700">{{ $u->email }}</td>
                            <td class="py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $u->role === 'admin' ? 'bg-red-50 text-[#C62828]' : ($u->role === 'operator' ? 'bg-[#153E75] text-white' : 'bg-[#EAF2FB] text-[#153E75]') }}">
                                    {{ $u->role }}
                                </span>
                            </td>
                            <td class="py-3.5 text-xs font-semibold text-[#153E75]">{{ $u->shipments_count }}</td>
                            <td class="py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('users.edit', $u) }}" class="px-2.5 py-1 rounded-lg bg-[#EAF2FB] text-[#153E75] text-xs font-semibold">Edit</a>
                                @if((int) auth()->id() !== (int) $u->id)
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" onsubmit="return confirm('Delete user {{ $u->email }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-[#C62828] text-xs font-semibold">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</div>
@endsection

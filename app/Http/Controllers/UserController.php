<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-users');

        $users = User::withCount('shipments')->orderBy('role')->orderBy('name')->paginate(12);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('users.create');
    }

    public function store(Request $request, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,operator,customer'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        $auditService->log('CREATE_USER', 'User', $user->id, null, ['email' => $user->email, 'role' => $user->role], Auth::id(), $request->ip());

        return redirect()->route('users.index')->with('success', "User {$user->name} ({$user->role}) created.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage-users');

        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-users');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:admin,operator,customer'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $old = ['email' => $user->email, 'role' => $user->role, 'name' => $user->name];

        $data = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        $auditService->log('UPDATE_USER', 'User', $user->id, $old, ['email' => $user->email, 'role' => $user->role, 'name' => $user->name], Auth::id(), $request->ip());

        return redirect()->route('users.index')->with('success', "User {$user->name} updated.");
    }

    public function destroy(Request $request, User $user, AuditService $auditService): RedirectResponse
    {
        Gate::authorize('manage-users');

        if ((int) Auth::id() === (int) $user->id) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own active account.');
        }

        if ($user->shipments()->exists()) {
            return redirect()->route('users.index')->with('error', "Cannot delete {$user->name} because they own shipment records.");
        }

        $old = ['email' => $user->email, 'role' => $user->role];
        $user->delete();

        $auditService->log('DELETE_USER', 'User', $user->id, $old, null, Auth::id(), $request->ip());

        return redirect()->route('users.index')->with('success', "User {$old['email']} deleted.");
    }
}

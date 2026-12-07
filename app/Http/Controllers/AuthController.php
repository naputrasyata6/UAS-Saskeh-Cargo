<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRouteName());
        }

        return view('auth.login');
    }

    public function login(Request $request, AuditService $auditService): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Password is required.',
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            $auditService->log('LOGIN', 'User', $user->id, null, ['role' => $user->role], $user->id, $request->ip());

            return redirect()->intended(route($user->dashboardRouteName()))
                ->with('success', "Welcome back, {$user->name}!");
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRouteName());
        }

        return view('auth.register');
    }

    public function register(Request $request, AuditService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Public registration always creates a customer account
        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $auditService->log('REGISTER', 'User', $user->id, null, ['role' => 'customer'], $user->id, $request->ip());

        return redirect()->route('customer.dashboard')
            ->with('success', 'Your SASKEH CARGO customer account has been created!');
    }

    public function quickLogin(string $role, AuditService $auditService): RedirectResponse
    {
        if (!app()->environment('local', 'testing')) {
            abort(403);
        }

        $allowedRoles = ['admin', 'operator', 'customer'];
        if (!in_array($role, $allowedRoles, true)) {
            return redirect()->route('login');
        }

        $user = User::where('role', $role)->first();
        if (!$user) {
            return redirect()->route('login')->withErrors(['email' => 'Demo account not found. Run database seeders.']);
        }

        Auth::login($user);
        request()->session()->regenerate();

        $auditService->log('QUICK_LOGIN', 'User', $user->id, null, ['role' => $user->role], $user->id, request()->ip());

        return redirect()->route($user->dashboardRouteName())
            ->with('success', "Signed in as {$user->name} (" . ucfirst($user->role) . ')');
    }

    public function logout(Request $request, AuditService $auditService): RedirectResponse
    {
        $userId = Auth::id();
        if ($userId) {
            $auditService->log('LOGOUT', 'User', $userId, null, null, $userId, $request->ip());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'You have been signed out securely.');
    }
}

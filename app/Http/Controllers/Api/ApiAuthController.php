<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ApiAuthController extends Controller
{
    public function register(Request $request, AuditService $auditService): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);

        $tokenResult = $user->createToken($request->input('device_name', 'api-client'));

        $auditService->log('API_REGISTER', 'User', $user->id, null, ['role' => 'customer'], $user->id, $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Registration successful.',
            'data' => [
                'user' => $user,
                'token' => $tokenResult['plainTextToken'],
                'token_type' => 'Bearer',
            ],
        ], 201);
    }

    public function login(Request $request, AuditService $auditService): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $tokenResult = $user->createToken($request->input('device_name', 'api-client'));

        $auditService->log('API_LOGIN', 'User', $user->id, null, ['role' => $user->role], $user->id, $request->ip());

        return response()->json([
            'success' => true,
            'message' => 'Authentication successful.',
            'data' => [
                'user' => $user,
                'token' => $tokenResult['plainTextToken'],
                'token_type' => 'Bearer',
            ],
        ], 200);
    }

    public function logout(Request $request, AuditService $auditService): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        if ($user) {
            $auditService->log('API_LOGOUT', 'User', $user->id, null, null, $user->id, $request->ip());
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out and token revoked.',
        ], 200);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ], 200);
    }
}

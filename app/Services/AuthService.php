<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Contracts\UserInterface;
use App\Http\Resources\AuthResource;

class AuthService
{
    public function __construct(protected UserInterface $users)
    {
    }

    /**
     * API Login for frontend UI
     *
     * reCAPTCHA verification is handled by LoginRequest.
     */
    public function apiLogin(array $credentials, Request $request)
    {
        // Validate credentials
        $user = $this->users->getByEmail($credentials['email']);

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Check account status
        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended.',
                'code' => 'USER_SUSPENDED',
            ], 403);
        }

        // Check email verification
        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Please verify your email address before logging in.',
                'errors' => [
                    'email' => [
                        'Please verify your email address before logging in.'
                    ]
                ],
            ], 422);
        }

        // Check two-factor authentication
        if ($user->two_factor_enabled) {
            session(['2fa:user:id' => $user->id]);

            return response()->json([
                'success' => false,
                'two_factor' => true,
                'message' => '2FA required'
            ]);
        }

        // Create API token
        $token = $user->createToken('API Token')->accessToken;

        $role = $user->getRoleNames()->first();

        // Return authenticated user resource
        return new AuthResource(
            $user,
            $role,
            $token,
            null
        );
    }

    /**
     * API Logout
     */
    public function apiLogout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            // Revoke all tokens for this user
            $user->tokens()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }
}

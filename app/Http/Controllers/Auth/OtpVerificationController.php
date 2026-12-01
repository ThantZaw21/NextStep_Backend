<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthResource;
use App\Http\Resources\UserResource;
use App\Services\RegistrationService;
use Illuminate\Http\Request;

class OtpVerificationController extends Controller
{
    public function verifyFrontend(Request $request, RegistrationService $service)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = $service->verifyWebCode($validated['email'], $validated['otp']);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.',
            ], 422);
        }

        $token = $user->createToken('React Frontend')->accessToken;

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully.',
            'user' => (new UserResource($user))->resolve($request),
            'token' => $token,
            'role' => $user->getRoleNames()->first(),
        ]);
    }

    public function verify(Request $request, RegistrationService $service)
    {
        $request->validate([
            'email' => 'required|email',
            'otp'   => 'required|string|size:6',
        ]);

        $data = $service->verifyCode($request->email, $request->otp);

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP code',
            ], 422);
        }

        $user = $data['user'];

        // Mark email verified
        $user->email_verified_at = now();
        $user->save();

        // Create token
        $token = $user->createToken('API Token')->accessToken;

        $role = $user->getRoleNames()->first();

        return new AuthResource(
            $user,
            $role,
            $token,
            null
        );
    }
}

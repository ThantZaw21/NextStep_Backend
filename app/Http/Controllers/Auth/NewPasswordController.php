<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyOtpRequest;
use App\Models\User;
use App\Services\PasswordResetService;
use App\Support\ReCaptcha;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    protected $passwordResetService;

    public function __construct(PasswordResetService $passwordResetService)
    {
        $this->passwordResetService = $passwordResetService;
    }

    /**
     * Display the password reset view (Web).
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle traditional Laravel password reset (Web).
     */
    public function storeWeb(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }

    /**
     * Display the password reset view (Web).
     */
    public function showForget(Request $request): View
    {
        $email = $request->email;
        $masked = $request->masked;

        return view('auth.reset-password', compact('email', 'masked'));
    }

    /**
     * Verify password reset OTP (API).
     */
    public function verifyForgotcode(VerifyOtpRequest $request): JsonResponse
    {
        if (
            !ReCaptcha::verify(
                $request->input('recaptcha_token'),
                'forgot_password'
            )
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Security verification failed.',
            ], 422);
        }

        $verificationCode = implode('', $request->otp);

        if (
            !$this->passwordResetService->verifyCode(
                $request->email,
                $verificationCode
            )
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.',
            ], 422);
        }

        // Generate a temporary password-reset authorization token.
        $resetToken = Str::random(64);

        Redis::setex(
            "password_reset_verified:{$request->email}",
            600,
            hash('sha256', $resetToken)
        );

        // OTP is no longer needed after successful verification.
        Redis::del("password_reset:{$request->email}");

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully. You can now reset your password.',
            'data' => [
                'email' => $request->email,
                'reset_token' => $resetToken,
            ],
        ]);
    }

    /**
     * Reset password after successful OTP verification (API).
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'reset_token' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::defaults(),
            ],
        ]);

        $storedToken = Redis::get(
            "password_reset_verified:{$validated['email']}"
        );

        if (
            !$storedToken ||
            !hash_equals(
                (string) $storedToken,
                hash('sha256', $validated['reset_token'])
            )
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Your password reset session has expired. Please verify your email again.',
            ], 422);
        }

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to find this account.',
            ], 404);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Remove the reset authorization so it cannot be reused.
        Redis::del("password_reset_verified:{$validated['email']}");

        event(new PasswordReset($user));

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. You can now log in.',
        ]);
    }

    /**
     * Resend password reset OTP (API).
     */
    public function resendCodePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $this->passwordResetService->resendCode($validated['email']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'A new verification code has been sent to your email.',
        ]);
    }
}

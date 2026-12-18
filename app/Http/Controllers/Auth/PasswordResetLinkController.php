<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetService;
use App\Support\ReCaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    protected $passwordResetService;

    public function __construct(PasswordResetService $passwordResetService)
    {
        $this->passwordResetService = $passwordResetService;
    }

    /**
     * Display the web forgot-password page.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle forgot-password requests from the React frontend.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'recaptcha_token' => ['required', 'string'],
        ]);

        // Verify reCAPTCHA before processing the request.
        if (
            !ReCaptcha::verify(
                $validated['recaptcha_token'],
                'forgot_password'
            )
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Security verification failed. Please try again.',
            ], 422);
        }

        try {
            $this->passwordResetService->generateOtp(
                $validated['email']
            );

            return response()->json([
                'success' => true,
                'message' => 'A password reset verification code has been sent to your email.',
                'data' => [
                    'email' => $validated['email'],
                    'masked_email' => $this->passwordResetService
                        ->maskEmail($validated['email']),
                ],
            ]);
        } catch (\Exception $e) {
            // Do not expose whether an email address is registered.
            if ($e->getMessage() === 'This email is not registered.') {
                return response()->json([
                    'success' => true,
                    'message' => 'If an account exists with this email, a verification code will be sent.',
                    'data' => [
                        'email' => $validated['email'],
                        'masked_email' => $this->passwordResetService
                            ->maskEmail($validated['email']),
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Unable to process your request right now. Please try again later.',
            ], 500);
        }
    }

    /**
     * Handle forgot-password requests from the traditional web frontend.
     */
    public function storeWeb(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (
            !ReCaptcha::verify(
                $request->input('recaptcha_token'),
                'forgot_password'
            )
        ) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'recaptcha_token' => 'Security verification failed. Please try again.',
                ]);
        }

        $status = Password::sendResetLink($validated);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\RegisterUserRequest;
use App\Models\User;
use App\Services\RegistrationService;
use App\Support\AdminDashboardAccess;
use App\Support\ReCaptcha;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\Hash;
use App\Services\RecaptchaService;

class RegisteredUserController extends Controller
{
    protected RegistrationService $registrationService;

    public function __construct(RegistrationService $registrationService)
    {
        $this->registrationService = $registrationService;
    }

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    public function storeWeb(RegisterRequest $request): RedirectResponse
    {
        if (!ReCaptcha::verify($request->input('recaptcha_token'), 'register')) {
            return back()->withInput($request->only('name', 'email'))
                ->withErrors([
                    'recaptcha_token' => 'Security verification failed. Please try again.',
                ]);
        }

        $validated = $request->validated();

        $email = strtolower(trim($validated['email']));

        $this->registrationService->storeWebPendingRegistration([
            'name' => $validated['name'],
            'email' => $email,
            'password' => $validated['password'],
        ]);

        $request->session()->put('pending_registration_email', $email);

        return redirect()->route('register.otp')
            ->with('status', 'We sent a verification code to your email.');
    }

    /**
     * Start a React client registration and return JSON instead of redirecting.
     */
    public function registerFrontend(Request $request): JsonResponse
    {
        $validated = validator($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_type' => [
                'sometimes',
                'required',
                'string',
                'in:company,job_seeker',
            ],
            'recaptcha_token' => ['required', 'string'],
        ])->validate();

        $isValid = app(RecaptchaService::class)->verify(
            $validated['recaptcha_token'],
            'register'
        );

        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'Security verification failed. Please try again.',
            ], 422);
        }

        $email = strtolower(trim($validated['email']));

        $registrationData = collect($validated)
            ->except('recaptcha_token')
            ->all();

        $this->registrationService->storeWebPendingRegistration([
            ...$registrationData,
            'email' => $email,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'A verification code was sent to your email.',
            'email' => $email,
        ], 201);
    }

    public function resendFrontendCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (!$this->registrationService->resendWebCode($validated['email'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot resend a verification code now. Try again later.',
            ], 429);
        }

        return response()->json([
            'success' => true,
            'message' => 'Verification code resent.',
        ]);
    }

    /**
     * Register user (API).
     */
    public function register(RegisterUserRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (!ReCaptcha::verify($request->input('recaptcha_token'), 'register')) {
            return response()->json([
                'success' => false,
                'message' => 'Security verification failed',
            ], 422);
        }

        // Hash password.
        $validated['password'] = bcrypt($validated['password']);

        // Store temporary user and send OTP.
        $this->registrationService->storeTempUser(
            $validated,
            $request->file('image')
        );

        return response()->json([
            'success' => true,
            'message' => 'OTP sent to email',
            'email' => $validated['email'],
        ], 200);
    }

    /**
     * Resend OTP (API).
     */
    public function resendCode(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $code = $this->registrationService->resendCode($request->email);

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot resend OTP now. Try later.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP resent successfully',
        ], 200);
    }
}

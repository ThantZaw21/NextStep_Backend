<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class OAuthController extends Controller
{
    // -------------------
    // Google OAuth
    // -------------------
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $providerUser = Socialite::driver('google')->user();
            $result = $this->loginOrRegister($providerUser, 'google');

            if (isset($result['error'])) {
                $frontendUrl = rtrim(config('app.frontend_url', env('NEXTSTEP_FRONTEND_URL', 'http://localhost:5173')), '/');

                return redirect()->away(
                    $frontendUrl.'/auth/google/callback?'.http_build_query([
                        'error' => $result['error'],
                    ])
                );
            }

            if (isset($result['two_factor_token'])) {
                $frontendUrl = rtrim(config('app.frontend_url', env('NEXTSTEP_FRONTEND_URL', 'http://localhost:5173')), '/');

                return redirect()->away(
                    $frontendUrl.'/auth/google/callback?'.http_build_query([
                        'two_factor_token' => $result['two_factor_token'],
                    ])
                );
            }

            $token = $result['user']->createToken('Google OAuth')->accessToken;
            $frontendUrl = rtrim(config('app.frontend_url', env('NEXTSTEP_FRONTEND_URL', 'http://localhost:5173')), '/');

            return redirect()->away(
                $frontendUrl.'/auth/google/callback?'.http_build_query([
                    'token' => $token,
                    'action' => $result['action'],
                ])
            );
        } catch (Throwable $exception) {
            report($exception);
            $frontendUrl = rtrim(config('app.frontend_url', env('NEXTSTEP_FRONTEND_URL', 'http://localhost:5173')), '/');

            return redirect()->away(
                $frontendUrl.'/auth/google/callback?'.http_build_query([
                    'error' => 'Google sign-in could not be completed. Please try again.',
                ])
            );
        }
    }

    public function verifyGoogleTwoFactor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ]);
        $cacheKey = $this->googleTwoFactorCacheKey($validated['challenge_token']);
        $userId = Cache::get($cacheKey);

        if (! $userId) {
            return response()->json([
                'message' => 'Your verification session expired. Please start Google sign-in again.',
            ], 422);
        }

        $user = User::find($userId);

        if (! $user || ! $user->is_active) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Your account is unavailable. Please contact support.',
            ], 403);
        }

        if (! $user->two_factor_enabled) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Two-factor verification is no longer required. Please start Google sign-in again.',
            ], 422);
        }

        $code = $validated['code'];
        $google2fa = app('pragmarx.google2fa');
        $isValid = preg_match('/^\d{6}$/', $code) === 1
            && $google2fa->verifyKey($user->google2fa_secret, $code);

        if (! $isValid && is_array($user->two_factor_recovery_codes)) {
            $recoveryCodes = $user->two_factor_recovery_codes;

            foreach ($recoveryCodes as $index => $hashedCode) {
                if (Hash::check(strtoupper($code), $hashedCode)) {
                    $isValid = true;
                    unset($recoveryCodes[$index]);
                    $user->two_factor_recovery_codes = array_values($recoveryCodes);
                    $user->save();
                    break;
                }
            }
        }

        if (! $isValid) {
            return response()->json([
                'message' => 'The verification code is invalid.',
            ], 422);
        }

        $token = $user->createToken('Google OAuth')->accessToken;
        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'token' => $token,
        ]);
    }

    // -------------------
    // GitHub OAuth
    // -------------------
    public function redirectToGithub()
    {
        return Socialite::driver('github')->redirect();
    }

    public function handleGithubCallback()
    {
        try {
            $providerUser = Socialite::driver('github')->user();
            $result = $this->loginOrRegister($providerUser, 'github');

            if (isset($result['error'])) {
                return redirect()->route('login')
                    ->withErrors(['oauth' => $result['error']]);
            }

            if (isset($result['two_factor_user_id'])) {
                return redirect()->route('twofactor.verify');
            }

            $token = $result['user']->createToken('GitHub OAuth')->accessToken;
            $frontendUrl = rtrim(config('app.frontend_url', env('NEXTSTEP_FRONTEND_URL', 'http://localhost:5173')), '/');

            return redirect()->away(
                $frontendUrl.'/auth/google/callback?'.http_build_query([
                    'token' => $token,
                    'action' => $result['action'],
                ])
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['oauth' => 'GitHub sign-in could not be completed. Please try again.']);
        }
    }

    // -------------------
    // Login or register user
    // -------------------
    private function loginOrRegister($providerUser, $provider)
    {
        if (! $providerUser->email) {
            return ['error' => 'This provider account did not return an email address.'];
        }

        // Check if user exists by email
        $user = User::where('email', $providerUser->email)->first();

        if ($user) {
            if (! $user->is_active) {
                return ['error' => 'Your account is suspended.'];
            }

            $action = 'login';
        } else {
            // New user → register
            $user = User::create([
                'name' => $providerUser->name ?? $providerUser->nickname,
                'email' => $providerUser->email,
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ]);

            $action = 'register';

        }
        // ------------------------------

        // -------------------------------
        // Store login type and action in session
        // -------------------------------
        session([
            'login_method' => $provider, // google, github
            'login_action' => $action,   // login or register
        ]);

        // -------------------------------
        // Store token in oauth_access_tokens table (optional)
        // -------------------------------
        // $clientId = DB::table('oauth_clients')
        //     ->where('name', 'like', '%' . $provider . '%')
        //     ->value('id') ?? 1; // default client id

        // $lastId = DB::table('oauth_access_tokens')->max('id') ?? 0;
        // $newId = $lastId + 1;

        // DB::table('oauth_access_tokens')->insert(
        //     [
        //         'id' => $newId,
        //         'user_id' => $user->id,
        //         'client_id' => $clientId,
        //         'name' => $provider,
        //         'revoked' => 0,
        //         'scopes' => null,
        //         'expires_at' => Carbon::now()->addHours(1),
        //         'created_at' => now(),
        //         'updated_at' => now(),
        //     ]
        // );
        // 2FA check
        // -------------------------------
        if ($user->two_factor_enabled) {
            $challengeToken = Str::random(64);
            Cache::put(
                $this->googleTwoFactorCacheKey($challengeToken),
                $user->id,
                now()->addMinutes(5)
            );

            return ['two_factor_token' => $challengeToken];
        }
        // -------------------------------
        // Redirect to home/dashboard
        // -------------------------------
        Auth::login($user);
        session()->regenerate();

        return ['user' => $user, 'action' => $action];
    }

    private function googleTwoFactorCacheKey(string $token): string
    {
        return 'oauth.google.two-factor.'.hash('sha256', $token);
    }
}

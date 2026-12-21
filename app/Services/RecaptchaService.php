<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecaptchaService
{
    public function verify(string $token, string $expectedAction): bool
    {
        try {
            $response = Http::asForm()->post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $token,
                ]
            );

            if (!$response->successful()) {
                Log::warning('reCAPTCHA verification request failed.', [
                    'status' => $response->status(),
                ]);

                return false;
            }

            $result = $response->json();
            $isValid = ($result['success'] ?? false) === true
                && ($result['score'] ?? 0) >= 0.5
                && ($result['action'] ?? '') === $expectedAction;

            if (!$isValid) {
                Log::warning('reCAPTCHA token rejected.', [
                    'success' => $result['success'] ?? false,
                    'score' => $result['score'] ?? null,
                    'action' => $result['action'] ?? null,
                    'expected_action' => $expectedAction,
                    'error_codes' => $result['error-codes'] ?? [],
                ]);
            }

            return $isValid;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

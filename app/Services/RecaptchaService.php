<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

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
                return false;
            }

            $result = $response->json();

            return ($result['success'] ?? false) === true
                && ($result['score'] ?? 0) >= 0.5
                && ($result['action'] ?? '') === $expectedAction;
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }
}

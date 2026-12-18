<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\RecaptchaService;
use Illuminate\Contracts\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required'],
            'terms' => ['accepted'],
            'recaptcha_token' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The Name field is required.',
            'email.required' => 'The Email field is required.',
            'password.required' => 'The Password field is required.',
            'password_confirmation.required' => 'The Confirm Password field is required.',
            'terms.accepted' => 'You must agree to the Terms and Conditions.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            // Skip reCAPTCHA verification if other validation fails.
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $isValid = app(RecaptchaService::class)->verify(
                $this->input('recaptcha_token'),
                'register'
            );

            if (!$isValid) {
                $validator->errors()->add(
                    'recaptcha_token',
                    'reCAPTCHA verification failed. Please try again.'
                );
            }
        });
    }
}

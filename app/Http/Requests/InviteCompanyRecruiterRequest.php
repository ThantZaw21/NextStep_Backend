<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InviteCompanyRecruiterRequest extends FormRequest
{
    /**
     * Determine whether the current user can make this request.
     *
     * Authentication and company-owner authorization
     * will be handled separately.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the recruiter invitation input.
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],
        ];
    }

    /**
     * Provide user-friendly validation messages.
     */
    public function messages(): array
    {
        return [
            'email.required' => "Please enter the recruiter's email address.",
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email address cannot exceed 255 characters.',
        ];
    }
}
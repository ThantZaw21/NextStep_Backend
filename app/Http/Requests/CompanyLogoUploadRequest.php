<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompanyLogoUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'logo' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.required' => 'Please select a company logo.',
            'logo.image' => 'The company logo must be an image.',
            'logo.mimes' => 'Only JPEG, PNG, and WebP images are allowed.',
            'logo.max' => 'The company logo must not exceed 2 MB.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompanyUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership authorization is handled by the repository.
        return true;
    }

    public function rules(): array
    {
        return [
            // Company information
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'registration_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'website' => ['sometimes', 'nullable', 'url', 'max:255'],
            'industry' => ['sometimes', 'nullable', 'string', 'max:100'],
            'company_size' => ['sometimes', 'nullable', 'string', 'max:50'],
            'founded_year' => ['sometimes', 'nullable', 'integer', 'min:1800', 'max:' . date('Y')],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'facebook_url' => ['sometimes', 'nullable', 'url', 'max:255'],

            // Business address
            'country_id' => ['sometimes', 'nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['sometimes', 'nullable', 'integer', 'exists:states,id'],
            'district_id' => ['sometimes', 'nullable', 'integer', 'exists:districts,id'],
            'township_id' => ['sometimes', 'nullable', 'integer', 'exists:townships,id'],
            'ward_id' => ['sometimes', 'nullable', 'integer', 'exists:wards,id'],
            'address_line' => ['sometimes', 'nullable', 'string', 'max:255'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];
    }
}

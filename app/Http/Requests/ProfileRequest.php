<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Personal Profile Validation
    |--------------------------------------------------------------------------
    */
    public function personalProfileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'career_status_id' => [
                'nullable',
                'integer',
                Rule::exists('common_values', 'id')
                    ->where('category', 'career_status')
                    ->where('is_active', true),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Education Validation
    |--------------------------------------------------------------------------
    */
    public function educationRules(): array
    {
        return [
            'institution' => ['required', 'string', 'max:255'],
            'degree' => ['nullable', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'academic_year' => ['nullable', 'string', 'max:255'],
            'start_year' => ['nullable', 'integer', 'digits:4'],
            'graduation_year' => [
                'nullable',
                'integer',
                'digits:4',
                'gte:start_year',
            ],
        ];
    }

    /*
|--------------------------------------------------------------------------
| Work Experience Validation
|--------------------------------------------------------------------------
*/

    public function experienceRules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:255'],
            'employment_type_id' => [
                'nullable',
                'integer',
                'exists:common_values,id',
            ],
            'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
                'required_unless:is_current,true',
            ],
            'is_current' => ['required', 'boolean'],
            'description' => ['nullable', 'string'],
        ];
    }
}

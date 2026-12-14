<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfferRequest extends FormRequest
{
    /**
     * Determine if the authenticated recruiter can send an offer.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Validate the job offer information.
     */
    public function rules(): array
    {
        return [
            // Salary information.
            'salary_min' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'salary_max' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:salary_min',
            ],

            'currency' => [
                'required',
                'string',
                'max:10',
            ],

            // Must reference an active payment_period common value.
            'salary_period_id' => [
                'nullable',
                'integer',
                Rule::exists('common_values', 'id')
                    ->where('category', 'payment_period')
                    ->where('is_active', true),
            ],

            // Offer details.
            'location' => [
                'nullable',
                'string',
                'max:255',
            ],

            'response_deadline' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'expected_start_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],

            'employer_message' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'job_type_id' => ['sometimes', 'required', 'exists:common_values,id'],
            'category_id' => ['sometimes', 'nullable', 'exists:job_categories,id'],
            'assigned_recruiter_id' => ['sometimes', 'nullable', 'exists:users,id'],
            'description' => ['sometimes', 'required', 'string'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'employment_type_id' => ['sometimes', 'nullable', 'exists:common_values,id'],
            'work_type_id' => ['sometimes', 'nullable', 'exists:common_values,id'],
            'experience_level_id' => ['sometimes', 'nullable', 'exists:common_values,id'],
            'vacancies' => ['sometimes', 'required', 'integer', 'min:1'],
            'payment_min' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'payment_max' => ['sometimes', 'nullable', 'numeric', 'gte:payment_min'],
            'payment_type_id' => ['sometimes', 'nullable', 'exists:common_values,id'],
            'payment_period_id' => ['sometimes', 'nullable', 'exists:common_values,id'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
            'internship_duration' => ['sometimes', 'nullable', 'string', 'max:255'],
            'internship_payment_status' => ['sometimes', 'nullable', 'in:paid,unpaid'],
            'student_eligibility' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'learning_objectives' => ['sometimes', 'nullable', 'string'],
            'responsibilities' => ['sometimes', 'nullable', 'string'],
            'qualifications' => ['sometimes', 'nullable', 'string'],
            'application_deadline' => ['sometimes', 'nullable', 'date', 'after:today'],
            'scheduled_at' => [
                'nullable',
                'required_if:action,scheduled',
                'date',
                'after:now',
            ],
            'action' => ['sometimes', 'required', 'in:draft,published,scheduled'],
        ];
    }
}
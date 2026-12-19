<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'job_type_id' => ['required', 'exists:common_values,id'],
            'category_id' => ['nullable', 'exists:job_categories,id'],
            'assigned_recruiter_id' => ['nullable', 'exists:users,id'],
            'description' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type_id' => ['nullable', 'exists:common_values,id'],
            'work_type_id' => ['nullable', 'exists:common_values,id'],
            'experience_level_id' => ['nullable', 'exists:common_values,id'],
            'vacancies' => ['required', 'integer', 'min:1'],
            'payment_min' => ['nullable', 'numeric', 'min:0'],
            'payment_max' => ['nullable', 'numeric', 'gte:payment_min'],
            'payment_type_id' => ['nullable', 'exists:common_values,id'],
            'payment_period_id' => ['nullable', 'exists:common_values,id'],
            'currency' => ['nullable', 'string', 'size:3'],
            'internship_duration' => ['nullable', 'string', 'max:255'],
            'internship_payment_status' => ['nullable', 'in:paid,unpaid'],
            'student_eligibility' => ['nullable', 'string', 'max:1000'],
            'learning_objectives' => ['nullable', 'string'],
            'responsibilities' => ['nullable', 'string'],
            'qualifications' => ['nullable', 'string'],
            'application_deadline' => ['nullable', 'date', 'after:today'],
            'scheduled_at' => [
                'nullable',
                'required_if:action,scheduled',
                'date',
                'after:now',
            ],
            'action' => ['required', 'in:draft,published,scheduled'],
        ];
    }
}

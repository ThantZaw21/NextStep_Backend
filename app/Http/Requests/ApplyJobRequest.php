<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyJobRequest extends FormRequest
{
    // Allow authenticated users to submit applications.
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    // Validate application submission data.
    public function rules(): array
    {
        return [
            'resume_id' => [
                'required',
                'integer',
                'exists:resumes,id',
            ],

            'cover_letter' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    // Custom validation messages.
    public function messages(): array
    {
        return [
            'resume_id.exists' => 'The selected resume does not exist.',
            'cover_letter.max' => 'The cover letter cannot exceed 5000 characters.',
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Basic job information
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'vacancies' => $this->vacancies,
            'internship_duration' => $this->internship_duration,
            'student_eligibility' => $this->student_eligibility,
            'learning_objectives' => $this->learning_objectives,
            'responsibilities' => $this->responsibilities,
            'qualifications' => $this->qualifications,
            'job_requirements' => $this->whenLoaded(
                'jobRequirements',
                fn () => $this->jobRequirements->pluck('requirement')->values(),
            ),
            'internship_payment_status' => $this->internship_payment_status,

            // Salary information
            'salary' => [
                'minimum' => $this->payment_min,
                'maximum' => $this->payment_max,
                'currency' => $this->currency,
                'type' => $this->paymentType?->label,
                'period' => $this->paymentPeriod?->label,
            ],

            // Important dates
            'created_at' => $this->created_at?->toISOString(),
            'application_deadline' => $this->application_deadline?->format('Y-m-d'),

            // Company information
            'company' => [
                'id' => $this->company?->id,
                'name' => $this->company?->name,
                'industry' => $this->company?->industry,
                'company_size' => $this->company?->company_size,
                'website' => $this->company?->website,
                'logo_url' => $this->company?->logo?->file_path
                    ? asset('storage/' . $this->company->logo->file_path)
                    : null,
            ],

            // Job classifications
            'job_type' => $this->jobType?->category === 'job_type'
                ? $this->jobType->label
                : null,
            'category' => $this->category?->name,
            'employment_type' => $this->employmentType?->category === 'employment_type'
                ? $this->employmentType->label
                : null,
            'work_type' => $this->workType?->category === 'work_type'
                ? $this->workType->label
                : null,
            'experience_level' => $this->experienceLevel?->category === 'experience_level'
                ? $this->experienceLevel->label
                : null,
        ];
    }
}

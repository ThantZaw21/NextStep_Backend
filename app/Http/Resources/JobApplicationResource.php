<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class JobApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            // Application information
            'id' => $this->id,
            'job_id' => $this->job_id,
            'application_reference' => $this->application_reference,
            'cover_letter' => $this->cover_letter,
            'applied_at' => $this->applied_at,

            // Related job information
            'job' => $this->whenLoaded('job', function () {
                return [
                    'id' => $this->job->id,
                    'title' => $this->job->title,
                    'location' => $this->job->location,
                    'payment_min' => $this->job->payment_min,
                    'payment_max' => $this->job->payment_max,
                    'application_deadline' => $this->job->application_deadline,

                    // Company information
                    'company' => $this->job->company ? [
                        'id' => $this->job->company->id,
                        'name' => $this->job->company->name,
                        'industry' => $this->job->company->industry,
                        'logo_url' => $this->job->company->logo?->file_path
                            ? asset('storage/' . $this->job->company->logo->file_path)
                            : null,
                    ] : null,
                ];
            }),

            // Application status
            'status' => $this->whenLoaded('status', function () {
                return [
                    'id' => $this->status->id,
                    'label' => $this->status->label,
                    'value' => $this->status->value,
                ];
            }),

            // Resume submitted with this application.
            'resume' => $this->whenLoaded('resume', function () {
                return $this->resume ? [
                    'id' => $this->resume->id,
                    'name' => $this->resume->name,
                    'file_name' => basename($this->resume->resume_file),
                ] : null;
            }),

            // Applicant information and professional profile.
            'user' => $this->whenLoaded('user', function () {

                $user = $this->user;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,

                    // Personal profile
                    'profile' => $user->userProfile ? [
                        'phone' => $user->userProfile->phone,
                        'location' => $user->userProfile->location,
                        'headline' => $user->userProfile->headline,
                        'bio' => $user->userProfile->bio,
                        'career_status_id' => $user->userProfile->career_status_id,
                        'career_status' => $user->userProfile->careerStatus ? [
                            'id' => $user->userProfile->careerStatus->id,
                            'label' => $user->userProfile->careerStatus->label,
                            'value' => $user->userProfile->careerStatus->value,
                        ] : null,
                    ] : null,

                    // Education history
                    'educations' => $user->educations->map(fn($education) => [
                        'institution' => $education->institution,
                        'degree' => $education->degree,
                        'major' => $education->major,
                        'academic_year' => $education->academic_year,
                        'start_year' => $education->start_year,
                        'graduation_year' => $education->graduation_year,
                    ]),

                    // Work experience
                    'experiences' => $user->experiences->map(fn($experience) => [
                        'company_name' => $experience->company_name,
                        'job_title' => $experience->job_title,
                        'employment_type_id' => $experience->employment_type_id,
                        'location' => $experience->location,
                        'start_date' => $experience->start_date,
                        'end_date' => $experience->end_date,
                        'is_current' => $experience->is_current,
                        'description' => $experience->description,
                    ]),

                    // Skills and proficiency
                    'skills' => $user->skills->map(fn($skill) => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                        'category' => $skill->category,
                        'proficiency_level_id' => $skill->pivot->proficiency_level_id,
                    ]),

                    // Certifications
                    'certifications' => $user->certifications->map(fn($certification) => [
                        'id' => $certification->id,
                        'title' => $certification->title,
                    ]),

                    // Uploaded resumes
                    'resumes' => $user->resumes->map(fn($resume) => [
                        'id' => $resume->id,
                        'name' => $resume->name,
                        'file_name' => basename($resume->resume_file),
                    ]),
                ];
            }),
            // Formal job offer information.
            'offer' => $this->whenLoaded('offer', function () {
                return $this->offer ? [
                    'id' => $this->offer->id,
                    'salary_min' => $this->offer->salary_min,
                    'salary_max' => $this->offer->salary_max,
                    'currency' => $this->offer->currency,

                    'salary_period' => $this->offer->salaryPeriod ? [
                        'id' => $this->offer->salaryPeriod->id,
                        'label' => $this->offer->salaryPeriod->label,
                        'value' => $this->offer->salaryPeriod->value,
                    ] : null,

                    'location' => $this->offer->location,
                    'response_deadline' => $this->offer->response_deadline,
                    'expected_start_date' => $this->offer->expected_start_date,
                    'employer_message' => $this->offer->employer_message,
                    'offered_at' => $this->offer->offered_at,
                ] : null;
            }),
        ];
    }
}

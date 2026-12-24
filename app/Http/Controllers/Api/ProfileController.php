<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Traits\HasMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Http\Requests\ProfileRequest;
use App\Services\ProfileService;
use App\Models\User;
use App\Models\Candidate;
use App\Models\CommonValue;
use App\Services\ProfileCompletionService;
class ProfileController extends Controller
{
    use HasMedia;

    // Inject ProfileService into this controller.
    public function __construct(
        protected ProfileService $profileService,
        protected ProfileCompletionService $profileCompletionService
    ) {
    }
    /**
     * Get the authenticated user's profile.
     */
    public function getProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $profile = $user->userProfile;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $profile?->phone,
                'location' => $profile?->location,
                'headline' => $profile?->headline,
                'bio' => $profile?->bio,
                'career_status_id' => $profile?->career_status_id,
            ],
        ]);
    }

    public function getCareerStatuses(): JsonResponse
    {
        $careerStatuses = CommonValue::query()
            ->where('category', 'career_status')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'label', 'value']);

        return response()->json([
            'success' => true,
            'data' => $careerStatuses,
        ]);
    }

    /**
     * Get the authenticated user's education records.
     */
    public function getEducations(Request $request): JsonResponse
    {
        $educations = $this->profileService->getEducations(
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $educations,
        ]);
    }

    /**
     * Create a new education record for the authenticated user.
     */
    public function storeEducation(ProfileRequest $request): JsonResponse
    {
        // Validate using the Education-specific rules.
        $validated = validator(
            $request->all(),
            $request->educationRules()
        )->validate();

        // Create the education record through the service layer.
        $education = $this->profileService->createEducation(
            $request->user(),
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Education added successfully.',
            'data' => $education,
        ], 201);
    }

    /**
     * Update an existing education record.
     */
    public function updateEducation(
        ProfileRequest $request,
        int $id
    ): JsonResponse {

        // Validate the submitted education data.
        $validated = validator(
            $request->all(),
            $request->educationRules()
        )->validate();

        // Update only the authenticated user's education record.
        $education = $this->profileService->updateEducation(
            $request->user(),
            $id,
            $validated
        );

        // Return 404 if the record does not belong to the user or does not exist.
        if (!$education) {
            return response()->json([
                'success' => false,
                'message' => 'Education record not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Education updated successfully.',
            'data' => $education,
        ]);
    }

    /**
     * Delete an existing education record.
     */
    public function deleteEducation(Request $request, int $id): JsonResponse
    {
        // Delete only the authenticated user's education record.
        $deleted = $this->profileService->deleteEducation(
            $request->user(),
            $id
        );

        // Return 404 if the record does not exist or belongs to another user.
        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Education record not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Education deleted successfully.',
        ]);
    }


    /*
|--------------------------------------------------------------------------
| Work Experience
|--------------------------------------------------------------------------
*/

    // Retrieve all work experiences.
    public function getExperiences(Request $request): JsonResponse
    {
        $experiences = $this->profileService->getExperiences(
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $experiences,
        ]);
    }

    // Create a new work experience.
    public function storeExperience(ProfileRequest $request): JsonResponse
    {
        $validated = validator(
            $request->all(),
            $request->experienceRules()
        )->validate();

        $experience = $this->profileService->createExperience(
            $request->user(),
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Work experience added successfully.',
            'data' => $experience,
        ], 201);
    }

    // Update an existing work experience.
    public function updateExperience(
        ProfileRequest $request,
        int $id
    ): JsonResponse {
        $validated = validator(
            $request->all(),
            $request->experienceRules()
        )->validate();

        $experience = $this->profileService->updateExperience(
            $request->user(),
            $id,
            $validated
        );

        if (!$experience) {
            return response()->json([
                'success' => false,
                'message' => 'Work experience not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Work experience updated successfully.',
            'data' => $experience,
        ]);
    }

    // Delete an existing work experience.
    public function deleteExperience(
        Request $request,
        int $id
    ): JsonResponse {
        $deleted = $this->profileService->deleteExperience(
            $request->user(),
            $id
        );

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Work experience not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Work experience deleted successfully.',
        ]);
    }

    /**
     * Update the authenticated user's personal information.
     */
    public function updateProfile(ProfileRequest $request): JsonResponse
    {
        $validated = validator(
            $request->all(),
            $request->personalProfileRules()
        )->validate();

        $user = $request->user();

        // Update information stored in the users table.
        $user->update([
            'name' => $validated['name'],
        ]);

        // Update or create the user's profile.
        $user->userProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'phone' => $validated['phone'] ?? null,
                'location' => $validated['location'] ?? null,
                'headline' => $validated['headline'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'career_status_id' => $validated['career_status_id'] ?? null,
            ]
        );

        $this->forgetCache(Candidate::class);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
        ]);
    }

    /**
     * Upload or replace the authenticated user's profile photo.
     */
    public function updateProfilePhoto(Request $request): JsonResponse
    {
        // Validate the uploaded image.
        $validated = $request->validate([
            'image' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        $user = $request->user();

        // Save the image using the existing media system.
        $this->updateMedia($user, $validated['image']);

        return response()->json([
            'success' => true,
            'message' => 'Profile photo updated successfully.',
        ]);
    }

    /**
     * Display the authenticated user's profile photo.
     */
    public function getProfilePhoto(Request $request): StreamedResponse
    {
        $user = $request->user();

        // Retrieve the user's existing profile photo.
        $media = $user->profileImage();

        // Return 404 if no photo exists.
        if (!$media || !Storage::disk('private')->exists($media->url)) {
            abort(404, 'Profile photo not found.');
        }

        // Stream the private image to the authenticated user.
        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Skills
    |--------------------------------------------------------------------------
    */

    // Retrieve all skills belonging to the authenticated user.
    public function getSkills(Request $request): JsonResponse
    {
        $skills = $this->profileService->getUserSkills(
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $skills,
        ]);
    }

    // Add a skill to the authenticated user's profile.
    public function storeSkill(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'proficiency_level_id' => [
                'nullable',
                'integer',
                'exists:common_values,id',
            ],
        ]);

        $skill = $this->profileService->addUserSkill(
            $request->user(),
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Skill added successfully.',
            'data' => $skill,
        ], 201);
    }

    // Update the proficiency level of an existing user skill.
    public function updateSkill(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'proficiency_level_id' => [
                'nullable',
                'integer',
                'exists:common_values,id',
            ],
        ]);

        $updated = $this->profileService->updateUserSkill(
            $request->user(),
            $id,
            $validated
        );

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Skill not found in your profile.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Skill updated successfully.',
        ]);
    }

    // Remove a skill from the authenticated user's profile.
    public function deleteSkill(Request $request, int $id): JsonResponse
    {
        $deleted = $this->profileService->removeUserSkill(
            $request->user(),
            $id
        );

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Skill not found in your profile.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Skill removed successfully.',
        ]);
    }

    // Get available skill proficiency levels.
    public function getProficiencyLevels(): JsonResponse
    {
        $levels = $this->profileService->getProficiencyLevels();

        return response()->json([
            'success' => true,
            'data' => $levels,
        ]);
    }



    /*
    |--------------------------------------------------------------------------
    | Career Interests
    |--------------------------------------------------------------------------
    */

    // Retrieve the user's selected job categories and custom interests.
    public function getCareerInterests(Request $request): JsonResponse
    {
        $user = $request->user();

        $jobCategories = $this->profileService->getUserJobCategories($user);

        $customInterests = $this->profileService
            ->getUserCustomCareerInterests($user);

        return response()->json([
            'success' => true,
            'data' => [
                'interests' => $jobCategories,
                'custom_interests' => $customInterests,
            ],
        ]);
    }

    // Update the user's selected job categories and custom interests.
    public function updateCareerInterests(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_ids' => ['present', 'array'],
            'category_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:job_categories,id',
            ],
            'custom_interests' => ['present', 'array'],
            'custom_interests.*' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        try {
            $this->profileService->syncCareerInterests(
                $request->user(),
                $validated['category_ids'],
                $validated['custom_interests']
            );

            return response()->json([
                'success' => true,
                'message' => 'Career interests updated successfully.',
            ]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }



    /*
    |--------------------------------------------------------------------------
    | Certifications
    |--------------------------------------------------------------------------
    */

    public function getCertifications(Request $request): JsonResponse
    {
        $certifications = $this->profileService->getUserCertifications(
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $certifications,
        ]);
    }

    public function storeCertification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $certification = $this->profileService->createCertification(
            $request->user(),
            ['title' => $validated['title']],
            $validated['image'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Certification added successfully.',
            'data' => $certification,
        ], 201);
    }

    public function updateCertification(
        Request $request,
        int $id
    ): JsonResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $certification = $this->profileService->updateCertification(
            $request->user(),
            $id,
            ['title' => $validated['title']],
            $validated['image'] ?? null
        );

        if (!$certification) {
            return response()->json([
                'success' => false,
                'message' => 'Certification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Certification updated successfully.',
            'data' => $certification,
        ]);
    }

    public function deleteCertification(
        Request $request,
        int $id
    ): JsonResponse {
        $deleted = $this->profileService->deleteCertification(
            $request->user(),
            $id
        );

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Certification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Certification deleted successfully.',
        ]);
    }

    public function getCertificationImage(
        Request $request,
        int $id
    ): StreamedResponse|JsonResponse {
        $certification = $request->user()
            ->certifications()
            ->with('media')
            ->find($id);

        if (!$certification || !$certification->media->first()) {
            abort(404, 'Certification image not found.');
        }

        $media = $certification->media->first();

        if (!Storage::disk('private')->exists($media->url)) {
            abort(404, 'Certification image file not found.');
        }

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            [
                'Cache-Control' => 'private, no-store',
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Resume
    |--------------------------------------------------------------------------
    */
    /**
     * Retrieve all resumes belonging to the authenticated user.
     */
    public function getResumes(Request $request): JsonResponse
    {
        $resumes = $this->profileService->getUserResumes(
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $resumes->map(function ($resume) {
                return [
                    'id' => $resume->id,
                    'name' => $resume->name,
                    'file_name' => basename($resume->resume_file),
                    'created_at' => $resume->created_at,
                    'updated_at' => $resume->updated_at,
                ];
            }),
        ]);
    }

    public function uploadResume(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'resume' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $resume = $this->profileService->uploadResume(
            $request->user(),
            $validated['resume'],
            $validated['name'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Resume uploaded successfully.',
            'data' => [
                'id' => $resume->id,
                'name' => $resume->name,
                'file_name' => basename($resume->resume_file),
            ],
        ]);
    }

    /**
     * Download a specific resume belonging to the authenticated user.
     */
    public function downloadResume(Request $request, int $id)
    {
        $resume = $this->profileService->getUserResumeById(
            $request->user(),
            $id
        );

        if (
            !$resume ||
            !Storage::disk('private')->exists($resume->resume_file)
        ) {
            abort(404, 'Resume not found.');
        }

        return Storage::disk('private')->download(
            $resume->resume_file,
            basename($resume->resume_file)
        );
    }

    /**
     * Delete a specific resume belonging to the authenticated user.
     */
    public function deleteResume(Request $request, int $id): JsonResponse
    {
        $deleted = $this->profileService->deleteResume(
            $request->user(),
            $id
        );

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Resume not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Resume deleted successfully.',
        ]);
    }

    /**
     * Get the authenticated user's profile completion status.
     */
    public function getProfileCompletion(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->profileCompletionService->check(
                $request->user()
            ),
        ]);
    }
}

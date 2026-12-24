<?php

namespace App\Services;

use App\Models\Education;
use App\Models\Skill;
use App\Models\User;
use App\Models\Experience;
use App\Repositories\ProfileRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\Certification;
use App\Models\Resume;
use App\Traits\HasMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProfileService
{
    use HasMedia;
    public function __construct(
        protected ProfileRepository $profileRepository
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Education
    |--------------------------------------------------------------------------
    */

    // Retrieve the authenticated user's education records.
    public function getEducations(User $user): Collection
    {
        return $this->profileRepository->getEducations($user);
    }

    // Create a new education record.
    public function createEducation(User $user, array $data): Education
    {
        return $this->profileRepository->createEducation($user, $data);
    }

    // Update an education record belonging to the authenticated user.
    public function updateEducation(
        User $user,
        int $id,
        array $data
    ): ?Education {
        $education = $this->profileRepository->findEducation($user, $id);

        if (!$education) {
            return null;
        }

        $this->profileRepository->updateEducation($education, $data);

        return $education->refresh();
    }

    // Delete an education record belonging to the authenticated user.
    public function deleteEducation(User $user, int $id): bool
    {
        $education = $this->profileRepository->findEducation($user, $id);

        if (!$education) {
            return false;
        }

        return $this->profileRepository->deleteEducation($education);
    }

    /*
|--------------------------------------------------------------------------
| Work Experience
|--------------------------------------------------------------------------
*/

    // Retrieve the user's work experiences.
    public function getExperiences(User $user): Collection
    {
        return $this->profileRepository->getExperiences($user);
    }

    // Create a new work experience.
    public function createExperience(User $user, array $data): Experience
    {
        return $this->profileRepository->createExperience($user, $data);
    }

    // Update an experience belonging to the user.
    public function updateExperience(
        User $user,
        int $id,
        array $data
    ): ?Experience {
        $experience = $this->profileRepository->findExperience($user, $id);

        if (!$experience) {
            return null;
        }

        $this->profileRepository->updateExperience($experience, $data);

        return $experience->refresh();
    }

    // Delete an experience belonging to the user.
    public function deleteExperience(User $user, int $id): bool
    {
        $experience = $this->profileRepository->findExperience($user, $id);

        if (!$experience) {
            return false;
        }

        return $this->profileRepository->deleteExperience($experience);
    }


    /*
    |--------------------------------------------------------------------------
    | Skills
    |--------------------------------------------------------------------------
    */

    // Retrieve all skills belonging to the authenticated user.
    public function getUserSkills(User $user): Collection
    {
        return $this->profileRepository->getUserSkills($user);
    }

    // Add a skill to the user's profile.
    public function addUserSkill(User $user, array $data): Skill
    {
        return DB::transaction(function () use ($user, $data) {

            $skill = $this->profileRepository->findOrCreateSkill(
                $data['name'],
                $data['category'] ?? null
            );

            $this->profileRepository->addUserSkill(
                $user,
                $skill,
                $data['proficiency_level_id'] ?? null
            );

            return $skill;
        });
    }

    // Update the proficiency level of a skill belonging to the user.
    public function updateUserSkill(
        User $user,
        int $skillId,
        array $data
    ): bool {
        return $this->profileRepository->updateUserSkill(
            $user,
            $skillId,
            $data['proficiency_level_id'] ?? null
        );
    }

    // Remove a skill from the user's profile.
    public function removeUserSkill(User $user, int $skillId): bool
    {
        return $this->profileRepository->removeUserSkill($user, $skillId) > 0;
    }

    // Retrieve available skill proficiency levels.
    public function getProficiencyLevels(): Collection
    {
        return $this->profileRepository->getProficiencyLevels();
    }



    /*
    |--------------------------------------------------------------------------
    | Career Interests
    |--------------------------------------------------------------------------
    */

    // Retrieve job categories selected by the user.
    public function getUserJobCategories(User $user): Collection
    {
        return $this->profileRepository->getUserJobCategories($user);
    }

    // Retrieve custom career interests belonging to the user.
    public function getUserCustomCareerInterests(User $user): Collection
    {
        return $this->profileRepository->getUserCustomCareerInterests($user);
    }

    // Save selected job categories and custom interests.
    public function syncCareerInterests(
        User $user,
        array $categoryIds,
        array $customInterests
    ): void {
        DB::transaction(function () use ($user, $categoryIds, $customInterests) {
            // Synchronize predefined job categories.
            $this->profileRepository->syncJobCategories(
                $user,
                $categoryIds
            );

            // Synchronize user-specific custom interests.
            $this->profileRepository->syncCustomCareerInterests(
                $user,
                $customInterests
            );
        });
    }



    /*
    |--------------------------------------------------------------------------
    | Certifications
    |--------------------------------------------------------------------------
    */

    public function getUserCertifications(User $user)
    {
        return $this->profileRepository->getUserCertifications($user);
    }

    public function createCertification(
        User $user,
        array $data,
        ?UploadedFile $image = null
    ): Certification {
        return DB::transaction(function () use ($user, $data, $image) {
            $certification = $this->profileRepository
                ->createCertification($user, $data);

            if ($image) {
                $this->updateMedia($certification, $image);
            }

            return $certification->load('media');
        });
    }

    public function updateCertification(
        User $user,
        int $id,
        array $data,
        ?UploadedFile $image = null
    ): ?Certification {
        $certification = $this->profileRepository
            ->findCertification($user, $id);

        if (!$certification) {
            return null;
        }

        DB::transaction(function () use ($certification, $data, $image) {
            $this->profileRepository->updateCertification(
                $certification,
                $data
            );

            if ($image) {
                $this->updateMedia($certification, $image);
            }
        });

        return $certification->load('media');
    }

    public function deleteCertification(User $user, int $id): bool
    {
        $certification = $this->profileRepository
            ->findCertification($user, $id);

        if (!$certification) {
            return false;
        }

        DB::transaction(function () use ($certification) {
            $this->deleteMedia($certification);

            $this->profileRepository->deleteCertification($certification);
        });

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Resume
    |--------------------------------------------------------------------------
    */

    // Retrieve all resumes belonging to the authenticated user.
    public function getUserResumes(User $user): Collection
    {
        return $this->profileRepository->getUserResumes($user);
    }

    // Upload and save a new resume without replacing existing resumes.
    public function uploadResume(User $user, UploadedFile $file, ?string $name = null): Resume
    {
        // Store the uploaded PDF privately.
        $newPath = $file->store('resumes', 'private');

        try {
            // Create a new database record for this resume.
            return $this->profileRepository->createResume(
                $user,
                $newPath,
                $name
            );
        } catch (Throwable $exception) {
            // Remove the uploaded file if database saving fails.
            Storage::disk('private')->delete($newPath);

            throw $exception;
        }
    }

    // Delete a specific resume belonging to the authenticated user.
    public function deleteResume(User $user, int $resumeId): bool
    {
        $resume = $this->profileRepository->findUserResume(
            $user,
            $resumeId
        );

        if (!$resume) {
            return false;
        }

        // Delete the database record first.
        $deleted = $this->profileRepository->deleteResume($resume);

        // Remove the physical file only after successful deletion.
        if ($deleted) {
            Storage::disk('private')->delete($resume->resume_file);
        }

        return $deleted;
    }

    // Retrieve a specific resume belonging to the user.
    public function getUserResumeById(User $user, int $resumeId): ?Resume
    {
        return $this->profileRepository->findUserResume(
            $user,
            $resumeId
        );
    }

}

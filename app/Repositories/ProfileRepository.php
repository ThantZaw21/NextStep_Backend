<?php

namespace App\Repositories;

use App\Models\CommonValue;
use App\Models\Skill;
use App\Models\User;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Certification;
use App\Models\Resume;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Collection;

class ProfileRepository extends BaseRepository
{
    public function __construct()
    {
        // Initialize BaseRepository with the User model.
        parent::__construct('User');
    }

    /*
    |--------------------------------------------------------------------------
    | Education
    |--------------------------------------------------------------------------
    */

    public function getEducations(User $user): Collection
    {
        return $user->educations()->latest()->get();
    }

    public function createEducation(User $user, array $data): Education
    {
        return $user->educations()->create($data);
    }

    public function findEducation(User $user, int $id): ?Education
    {
        return $user->educations()->find($id);
    }

    public function updateEducation(Education $education, array $data): bool
    {
        return $education->update($data);
    }

    public function deleteEducation(Education $education): bool
    {
        return $education->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Work Experience
    |--------------------------------------------------------------------------
    */

    public function getExperiences(User $user): Collection
    {
        return $user->experiences()->latest('start_date')->get();
    }

    public function createExperience(User $user, array $data): Experience
    {
        return $user->experiences()->create($data);
    }

    public function findExperience(User $user, int $id): ?Experience
    {
        return $user->experiences()->find($id);
    }

    public function updateExperience(Experience $experience, array $data): bool
    {
        return $experience->update($data);
    }

    public function deleteExperience(Experience $experience): bool
    {
        return $experience->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Skills
    |--------------------------------------------------------------------------
    */

    public function getUserSkills(User $user): Collection
    {
        return $user->skills()->orderBy('name')->get();
    }

    public function findOrCreateSkill(
        string $name,
        ?string $category = null
    ): Skill {
        return Skill::firstOrCreate(
            ['name' => trim($name)],
            ['category' => $category]
        );
    }

    public function addUserSkill(
        User $user,
        Skill $skill,
        ?int $proficiencyLevelId = null
    ): void {
        $user->skills()->syncWithoutDetaching([
            $skill->id => [
                'proficiency_level_id' => $proficiencyLevelId,
            ],
        ]);
    }

    public function updateUserSkill(
        User $user,
        int $skillId,
        ?int $proficiencyLevelId
    ): bool {
        $skillExists = $user->skills()
            ->where('skills.id', $skillId)
            ->exists();

        if (!$skillExists) {
            return false;
        }

        $user->skills()->updateExistingPivot($skillId, [
            'proficiency_level_id' => $proficiencyLevelId,
        ]);

        return true;
    }

    public function removeUserSkill(User $user, int $skillId): int
    {
        return $user->skills()->detach($skillId);
    }

    public function getProficiencyLevels(): Collection
    {
        return CommonValue::query()
            ->where('category', 'proficiency_level')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'label', 'value']);
    }

    /*
    |--------------------------------------------------------------------------
    | Career Interests
    |--------------------------------------------------------------------------
    */

    // Get the job categories selected by a user.
    public function getUserJobCategories(User $user): Collection
    {
        return $user->jobCategories()
            ->with('industry')
            ->orderBy('name')
            ->get();
    }

    // Synchronize the user's selected job categories.
    public function syncJobCategories(User $user, array $categoryIds): void
    {
        $validIds = JobCategory::query()
            ->whereIn('id', $categoryIds)
            ->pluck('id')
            ->all();

        if (count($validIds) !== count(array_unique($categoryIds))) {
            throw new \InvalidArgumentException(
                'One or more selected job categories are invalid.'
            );
        }

        $user->jobCategories()->sync($validIds);
    }

    // Get custom interests belonging to a user.
    public function getUserCustomCareerInterests(User $user): Collection
    {
        return $user->customCareerInterests()
            ->orderBy('name')
            ->get();
    }

    // Synchronize the user's custom interests.
    public function syncCustomCareerInterests(
        User $user,
        array $interests
    ): void {
        $normalized = collect($interests)
            ->map(fn($name) => trim($name))
            ->filter()
            ->unique(fn($name) => mb_strtolower($name))
            ->values();

        // Remove all custom interests when the submitted list is empty.
        if ($normalized->isEmpty()) {
            $user->customCareerInterests()->delete();

            return;
        }

        // Remove interests that are no longer selected.
        $user->customCareerInterests()
            ->whereNotIn('name', $normalized->all())
            ->delete();

        // Add new interests without creating duplicates.
        foreach ($normalized as $name) {
            $user->customCareerInterests()->firstOrCreate([
                'name' => $name,
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Certifications
    |--------------------------------------------------------------------------
    */

    public function getUserCertifications(User $user): Collection
    {
        return $user->certifications()
            ->with('media')
            ->latest()
            ->get();
    }

    public function createCertification(User $user, array $data): Certification
    {
        return $user->certifications()->create($data);
    }

    public function findCertification(User $user, int $id): ?Certification
    {
        return $user->certifications()->find($id);
    }

    public function updateCertification(
        Certification $certification,
        array $data
    ): bool {
        return $certification->update($data);
    }

    public function deleteCertification(Certification $certification): bool
    {
        return $certification->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Resume
    |--------------------------------------------------------------------------
    */

    public function getUserResumes(User $user): Collection
    {
        return $user->resumes()->latest()->get();
    }

    public function findUserResume(User $user, int $resumeId): ?Resume
    {
        return $user->resumes()->find($resumeId);
    }

    public function createResume(User $user, string $filePath, ?string $name = null): Resume
    {
        return $user->resumes()->create([
            'resume_file' => $filePath,
            'name' => $name,
        ]);
    }

    public function deleteResume(Resume $resume): bool
    {
        return $resume->delete();
    }
}

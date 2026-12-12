<?php

namespace App\Repositories;

use App\Models\CommonValue;
use App\Models\Skill;
use App\Models\User;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Certification;
use App\Models\MasterDataItem;
use App\Models\Resume;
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

    // Retrieve all education records belonging to the authenticated user.
    public function getEducations(User $user): Collection
    {
        return $user->educations()->latest()->get();
    }

    // Create a new education record for the user.
    public function createEducation(User $user, array $data): Education
    {
        return $user->educations()->create($data);
    }

    // Find an education record belonging to the specified user.
    public function findEducation(User $user, int $id): ?Education
    {
        return $user->educations()->find($id);
    }

    // Update an existing education record.
    public function updateEducation(Education $education, array $data): bool
    {
        return $education->update($data);
    }

    // Delete an existing education record.
    public function deleteEducation(Education $education): bool
    {
        return $education->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Work Experience
    |--------------------------------------------------------------------------
    */

    // Retrieve all work experiences belonging to the user.
    public function getExperiences(User $user): Collection
    {
        return $user->experiences()->latest('start_date')->get();
    }

    // Create a new work experience.
    public function createExperience(User $user, array $data): Experience
    {
        return $user->experiences()->create($data);
    }

    // Find an experience belonging to the user.
    public function findExperience(User $user, int $id): ?Experience
    {
        return $user->experiences()->find($id);
    }

    // Update an existing experience.
    public function updateExperience(Experience $experience, array $data): bool
    {
        return $experience->update($data);
    }

    // Delete an existing experience.
    public function deleteExperience(Experience $experience): bool
    {
        return $experience->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Skills
    |--------------------------------------------------------------------------
    */

    // Retrieve skills associated with the authenticated user.
    public function getUserSkills(User $user): Collection
    {
        return $user->skills()->orderBy('name')->get();
    }

    // Find an existing skill or create it if it does not exist.
    public function findOrCreateSkill(
        string $name,
        ?string $category = null
    ): Skill {
        return Skill::firstOrCreate(
            ['name' => trim($name)],
            ['category' => $category]
        );
    }

    // Attach a skill to the user.
    // If the user already has it, update its proficiency level.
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

    // Update the proficiency level of a user's skill.
    public function updateUserSkill(
        User $user,
        int $skillId,
        ?int $proficiencyLevelId
    ): bool {
        // Check whether this skill belongs to the authenticated user.
        $skillExists = $user->skills()
            ->where('skills.id', $skillId)
            ->exists();

        if (!$skillExists) {
            return false;
        }

        // Update the pivot table.
        // Zero affected rows does not necessarily mean failure:
        // the proficiency level might already have the submitted value.
        $user->skills()->updateExistingPivot($skillId, [
            'proficiency_level_id' => $proficiencyLevelId,
        ]);

        return true;
    }

    // Remove the skill from the user without deleting the global skill.
    public function removeUserSkill(User $user, int $skillId): int
    {
        return $user->skills()->detach($skillId);
    }

    // Get active proficiency levels, ordered by sort_order.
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

    // Get active career-interest options from master data.
    public function getCareerInterestOptions(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', function ($query) {
                $query->where('key', 'career-interest');
            })
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'value', 'label']);
    }

    // Get the career interests selected by a user.
    public function getUserCareerInterests(User $user): Collection
    {
        return $user->careerInterests()
            ->where('master_data_items.is_active', true)
            ->orderBy('master_data_items.sort_order')
            ->get(['master_data_items.id', 'value', 'label']);
    }

    // Save the user's selected career interests.
    public function syncCareerInterests(User $user, array $interestIds): void
    {
        $validIds = MasterDataItem::query()
            ->whereHas('category', function ($query) {
                $query->where('key', 'career-interest');
            })
            ->where('is_active', true)
            ->whereIn('id', $interestIds)
            ->pluck('id')
            ->all();

        if (count($validIds) !== count(array_unique($interestIds))) {
            throw new \InvalidArgumentException(
                'One or more selected career interests are invalid.'
            );
        }

        $user->careerInterests()->sync($validIds);
    }

    /*
    |--------------------------------------------------------------------------
    | Certifications
    |--------------------------------------------------------------------------
    */

    // Get all certifications belonging to the user.
    public function getUserCertifications(User $user): Collection
    {
        return $user->certifications()
            ->with('media')
            ->latest()
            ->get();
    }

    // Create a certification record.
    public function createCertification(User $user, array $data): Certification
    {
        return $user->certifications()->create($data);
    }

    // Find a certification belonging to the specified user.
    public function findCertification(User $user, int $id): ?Certification
    {
        return $user->certifications()->find($id);
    }

    // Update a certification.
    public function updateCertification(
        Certification $certification,
        array $data
    ): bool {
        return $certification->update($data);
    }

    // Delete a certification record.
    public function deleteCertification(Certification $certification): bool
    {
        return $certification->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Resume
    |--------------------------------------------------------------------------
    */

    // Retrieve all resumes belonging to the authenticated user.
    public function getUserResumes(User $user): Collection
    {
        return $user->resumes()->latest()->get();
    }

    // Find a specific resume belonging to the authenticated user.
    public function findUserResume(User $user, int $resumeId): ?Resume
    {
        return $user->resumes()->find($resumeId);
    }

    // Create a new resume record for the user.
    public function createResume(User $user, string $filePath): Resume
    {
        return $user->resumes()->create([
            'resume_file' => $filePath,
        ]);
    }

    // Delete a resume record.
    public function deleteResume(Resume $resume): bool
    {
        return $resume->delete();
    }
}

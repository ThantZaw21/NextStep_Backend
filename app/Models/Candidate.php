<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Candidate view of a user record, used to apply candidate-specific policies
 * while reusing the existing user table and profile relationships.
 */
class Candidate extends User
{
    protected $table = 'users';

    // Candidate is a specialized view of a user row, so its relationships
    // must retain the users table's `user_id` foreign keys.
    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_users', 'user_id', 'company_id')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    public function clientProfiles()
    {
        return $this->hasMany(ClientProfile::class, 'user_id');
    }

    public function organizations()
    {
        return $this->belongsToMany(Organization::class, 'client_profiles', 'user_id', 'organization_id');
    }

    public function clientProfile()
    {
        return $this->hasOne(ClientProfile::class, 'user_id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function userProfile()
    {
        return $this->hasOne(UserProfile::class, 'user_id');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(Education::class, 'user_id');
    }

    public function experiences()
    {
        return $this->hasMany(Experience::class, 'user_id');
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'user_skills', 'user_id', 'skill_id')
            ->withPivot('proficiency_level_id', 'created_at');
    }

    public function certifications()
    {
        return $this->hasMany(Certification::class, 'user_id');
    }

    public function resumes()
    {
        return $this->hasMany(Resume::class, 'user_id');
    }

    public function careerInterests()
    {
        return $this->belongsToMany(
            MasterDataItem::class,
            'user_career_interests',
            'user_id',
            'master_data_item_id'
        )->withTimestamps();
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'user_id');
    }

    public function getMorphClass(): string
    {
        return User::class;
    }
}

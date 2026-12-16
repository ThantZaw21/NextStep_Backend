<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'array',
            'is_active' => 'boolean', // Add this
        ];
    }

    // A user can belong to multiple companies.
    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_users')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    public function getNameAttribute()
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    public function setNameAttribute(string $name): void
    {
        [$firstName, $lastName] = array_pad(
            preg_split('/\s+/', trim($name), 2) ?: [],
            2,
            ''
        );

        $this->attributes['first_name'] = $firstName;
        $this->attributes['last_name'] = $lastName;
    }

    public function clientProfiles()
    {
        return $this->hasMany(ClientProfile::class);
    }

    public function organizations()
    {
        return $this->belongsToMany(
            Organization::class,
            'client_profiles'
        );
    }

    public function organizationId(): ?int
    {
        return $this->clientProfile?->organization_id;
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function clientProfile()
    {
        return $this->hasOne(ClientProfile::class);
    }

    public function profileImage()
    {
        return $this->relationLoaded('media')
            ? $this->getRelation('media')->first()
            : $this->media()->first();
    }

    public function userProfile()
    {
        return $this->hasOne(UserProfile::class);
    }

    public function educations()
    {
        return $this->hasMany(Education::class);
    }

    public function experiences()
    {
        return $this->hasMany(Experience::class);
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'user_skills')
            ->withPivot('proficiency_level_id', 'created_at');
    }


    // A user can have multiple certifications.
    public function certifications()
    {
        return $this->hasMany(Certification::class);
    }

    /**
     * A user can have multiple resumes.
     */
    public function resumes()
    {
        return $this->hasMany(Resume::class);
    }

    // A user can select multiple career interests.
    public function careerInterests()
    {
        return $this->belongsToMany(
            MasterDataItem::class,
            'user_career_interests'
        )->withTimestamps();
    }
    // Retrieve all job applications submitted by this user.
    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    // A user can select multiple job categories.
    public function jobCategories(): BelongsToMany
    {
        return $this->belongsToMany(
            JobCategory::class,
            'user_job_categories'
        )->withTimestamps();
    }

    // A user can add multiple custom career interests.
    public function customCareerInterests(): HasMany
    {
        return $this->hasMany(UserCustomCareerInterest::class);
    }
}

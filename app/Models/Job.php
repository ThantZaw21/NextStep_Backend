<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends BaseModel
{
    protected $fillable = [
        'company_id',
        'created_by',
        'title',
        'job_type_id',
        'category_id',
        'assigned_recruiter_id',
        'description',
        'location',
        'employment_type_id',
        'work_type_id',
        'experience_level_id',
        'vacancies',
        'payment_min',
        'payment_max',
        'payment_type_id',
        'payment_period_id',
        'currency',
        'internship_duration',
        'internship_payment_status',
        'student_eligibility',
        'learning_objectives',
        'responsibilities',
        'qualifications',
        'application_deadline',
        'scheduled_at',
        'status_id',
    ];

    protected $casts = [
        'application_deadline' => 'date',
        'scheduled_at' => 'datetime',
        'payment_min' => 'decimal:2',
        'payment_max' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_recruiter_id');
    }


    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class);
    }

    public function jobType(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'job_type_id');
    }

    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'employment_type_id');
    }

    public function workType(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'work_type_id');
    }

    public function experienceLevel(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'experience_level_id');
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'payment_type_id');
    }

    public function paymentPeriod(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'payment_period_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'status_id');
    }

    // Retrieve all applications submitted for this job.
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function jobRequirements(): HasMany
    {
        return $this->hasMany(JobRequirement::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobApplication extends BaseModel
{
    protected $fillable = [
        'application_reference',
        'job_id',
        'user_id',
        'resume_id',
        'cover_letter',
        'status_id',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];

    // The application belongs to one job.
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    // The application belongs to one applicant.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // The application may reference the resume used.
    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    // The application has one current status.
    public function status(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'status_id');
    }

    // One application can have multiple interviews.
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class, 'job_application_id');
    }

    public function offer(): HasOne
    {
        return $this->hasOne(JobOffer::class, 'application_id');
    }
}

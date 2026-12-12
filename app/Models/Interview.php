<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interview extends Model
{
    protected $fillable = [
        'job_application_id',
        'scheduled_by',
        'interviewer_id',
        'interview_type_id',
        'scheduled_at',
        'meeting_link',
        'location',
        'status_id',
        'notes',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function scheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewer_id');
    }

    public function interviewType(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'interview_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'status_id');
    }
}

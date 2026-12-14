<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobOffer extends BaseModel
{
    protected $fillable = [
        'application_id',
        'salary_min',
        'salary_max',
        'currency',
        'salary_period_id',
        'location',
        'response_deadline',
        'expected_start_date',
        'employer_message',
        'offered_at',
    ];

    protected $casts = [
        'salary_min' => 'decimal:2',
        'salary_max' => 'decimal:2',
        'response_deadline' => 'date',
        'expected_start_date' => 'date',
        'offered_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'application_id');
    }

    public function salaryPeriod(): BelongsTo
    {
        return $this->belongsTo(CommonValue::class, 'salary_period_id');
    }
}
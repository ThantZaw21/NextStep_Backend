<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobRequirement extends BaseModel
{
    protected $fillable = [
        'job_id',
        'requirement',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}

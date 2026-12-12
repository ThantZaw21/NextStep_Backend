<?php

namespace App\Models;

class Experience extends BaseModel
{
    protected $fillable = [
        'user_id',
        'company_name',
        'job_title',
        'employment_type_id',
        'location',
        'start_date',
        'end_date',
        'is_current',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
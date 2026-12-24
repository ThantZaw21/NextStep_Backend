<?php

namespace App\Models;

class UserProfile extends BaseModel
{
    protected $fillable = [
        'user_id',
        'phone',
        'location',
        'headline',
        'bio',
        'career_status_id',
    ];

    // A user profile belongs to one user.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function careerStatus()
    {
        return $this->belongsTo(CommonValue::class, 'career_status_id');
    }
}
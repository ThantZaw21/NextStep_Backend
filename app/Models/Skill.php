<?php

namespace App\Models;

class Skill extends BaseModel
{
    protected $fillable = [
        'name',
        'category',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_skills')
            ->withPivot('proficiency_level_id', 'created_at');
    }
}
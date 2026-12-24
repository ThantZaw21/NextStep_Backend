<?php

namespace App\Models;

class Resume extends BaseModel
{
    protected $table = 'resumes';

    protected $fillable = [
        'user_id',
        'resume_file',
        'name',
    ];

    // A resume belongs to one user.
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

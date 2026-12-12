<?php

namespace App\Models;

class Resume extends BaseModel
{
    protected $table = 'resumes';

    protected $fillable = [
        'user_id',
        'resume_file',
    ];

    // A resume belongs to one user.
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

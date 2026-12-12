<?php

namespace App\Models;

class Certification extends BaseModel
{
    protected $table = 'certifications';

    protected $fillable = [
        'user_id',
        'title',
    ];

    // A certification belongs to one user.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // A certification can have associated certificate images.
    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}

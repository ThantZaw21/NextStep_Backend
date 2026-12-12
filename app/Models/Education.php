<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Education extends Model
{
    protected $table = 'educations';
    // Fields allowed for mass assignment.
    protected $fillable = [
        'user_id',
        'institution',
        'degree',
        'major',
        'academic_year',
        'start_year',
        'graduation_year',
    ];

    // Each education record belongs to one user.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Industry extends BaseModel
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function jobCategories(): HasMany
    {
        return $this->hasMany(JobCategory::class);
    }
}

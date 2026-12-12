<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ward extends BaseModel
{
    protected $fillable = [
        'township_id',
        'source_id',
        'name',
        'name_local',
        'slug',
        'postal_code',
        'latitude',
        'longitude',
    ];

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }
}

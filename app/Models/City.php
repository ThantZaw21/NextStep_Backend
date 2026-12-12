<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends BaseModel
{
    protected $fillable = [
        'region_state_id',
        'name',
    ];

    // A city belongs to one region or state.
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'region_state_id');
    }

    // A city can have multiple addresses.
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
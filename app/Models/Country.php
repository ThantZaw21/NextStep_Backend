<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends BaseModel
{
    protected $fillable = [
        'name',
        'iso_code',
    ];
    public function states(): HasMany
    {
        return $this->hasMany(State::class);
    }
}

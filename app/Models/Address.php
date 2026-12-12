<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Address extends BaseModel
{
    protected $fillable = [
        'country_id',
        'state_id',
        'district_id',
        'township_id',
        'ward_id',
        'state_name',
        'district_name',
        'township_name',
        'ward_name',
        'address_line',
        'postal_code',
    ];

    // An address can be associated with multiple companies.
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    // An address belongs to one state or region.
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }
}

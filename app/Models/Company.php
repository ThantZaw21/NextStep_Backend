<?php

namespace App\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends BaseModel
{
    use HasFactory;

    // Define the fields that can be mass assigned
    protected $fillable = [
        'name',
        'registration_number',
        'description',
        'email',
        'phone',
        'website',
        'industry',
        'is_active',
        'company_size',
        'founded_year',
        'facebook_url',
        'address_id',
    ];

    // Define the data types for specific attributes
    protected function casts(): array
    {
        return [
            'founded_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // A company can have multiple users.
    public function users()
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    // A company belongs to one address.
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function logo(): HasOne
    {
        return $this->hasOne(Image::class, 'related_record_id')
            ->where('related_table', 'companies')
            ->where('image_type', 'logo');
    }
}
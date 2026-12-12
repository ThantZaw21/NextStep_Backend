<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyInvitation extends Model
{
    // Fields that can be assigned when creating or updating an invitation.
    protected $fillable = [
        'company_id',
        'invited_by',
        'email',
        'role_id',
        'token_hash',
        'expires_at',
        'accepted_at',
        'accepted_by',
        'revoked_at',
    ];

    // Automatically convert invitation timestamps into Carbon date objects.
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    // The invitation belongs to one company.
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // The user who sent the invitation.
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    // The company role offered by this invitation.
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // The user who accepted the invitation.
    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }
}

<?php

namespace App\Repositories;

use App\Models\CompanyInvitation;

class CompanyInvitationRepository extends BaseRepository
{
    public function __construct()
    {
        // Initialize BaseRepository with the CompanyInvitation model.
        parent::__construct('CompanyInvitation');
    }

    /**
     * Create and persist a new company invitation.
     */
    public function create(array $data): CompanyInvitation
    {
        return $this->model->create($data);
    }

    /**
     * Find an existing pending invitation for the same company and email.
     */
    public function findPendingByCompanyAndEmail(
        int $companyId,
        string $email
    ): ?CompanyInvitation {
        return $this->model->newQuery()
            ->where('company_id', $companyId)
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->whereRaw('expires_at > CURRENT_TIMESTAMP')
            ->first();
    }


    /**
     * Retrieve all pending invitations for a company.
     */
    public function getPendingByCompany(int $companyId)
    {
        return $this->model->newQuery()
            ->where('company_id', $companyId)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->whereRaw('expires_at > CURRENT_TIMESTAMP')
            ->with(['inviter:id,first_name,last_name'])
            ->latest()
            ->get([
                'id',
                'company_id',
                'invited_by',
                'email',
                'role_id',
                'expires_at',
                'created_at',
            ]);
    }


    /**
     * Find and lock an invitation using its hashed token.
     *
     * The row lock prevents concurrent requests from accepting
     * the same invitation simultaneously.
     */
    public function findByTokenHash(string $tokenHash): ?CompanyInvitation
    {
        return $this->model->newQuery()
            ->where('token_hash', $tokenHash)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Find and lock a pending invitation belonging to a company.
     */
    public function findPendingById(
        int $companyId,
        int $invitationId
    ): ?CompanyInvitation {
        return $this->model->newQuery()
            ->where('company_id', $companyId)
            ->whereKey($invitationId)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->lockForUpdate()
            ->first();
    }

    /**
     * Check expiry using the same database clock as the TIMESTAMP column.
     */
    public function isExpired(CompanyInvitation $invitation): bool
    {
        return $this->model->newQuery()
            ->whereKey($invitation->getKey())
            ->whereRaw('expires_at <= CURRENT_TIMESTAMP')
            ->exists();
    }

    /**
     * Persist changes made to an existing invitation.
     */
    public function save(CompanyInvitation $invitation): bool
    {
        return $invitation->save();
    }
}

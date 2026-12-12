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
            ->where('expires_at', '>', now())
            ->first();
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
     * Persist changes made to an existing invitation.
     */
    public function save(CompanyInvitation $invitation): bool
    {
        return $invitation->save();
    }
}

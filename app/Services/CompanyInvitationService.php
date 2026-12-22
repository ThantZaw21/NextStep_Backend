<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyInvitation;
use App\Models\Role;
use App\Models\User;
use App\Mail\CompanyRecruiterInvitationMail;
use App\Repositories\CompanyInvitationRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;

class CompanyInvitationService
{
    public function __construct(
        protected CompanyInvitationRepository $invitationRepository
    ) {
    }


    /**
     * Retrieve pending invitations for a company.
     */
    public function getPendingInvitations(int $companyId)
    {
        return $this->invitationRepository
            ->getPendingByCompany($companyId);
    }


    /**
     * Create a recruiter invitation for a company.
     *
     * Returns the created CompanyInvitation model.
     * Only the hashed token is stored in the database.
     */
    public function inviteRecruiter(
        Company $company,
        User $inviter,
        string $email
    ): CompanyInvitation {
        // 1. Create the invitation inside a database transaction.
        // The transaction returns both the invitation and plain token.
        $result = DB::transaction(function () use ($company, $inviter, $email) {

            $email = strtolower(trim($email));

            // 2. Ensure the authenticated user owns this company.
            $this->authorizeCompanyOwner($company, $inviter);

            // 4. Prevent inviting someone who is already a company member.
            $alreadyMember = $company->users()
                ->whereRaw('LOWER(users.email) = ?', [$email])
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'email' => [
                        'This user is already a member of your company.'
                    ],
                ]);
            }

            // 5. Prevent duplicate active invitations.
            $pendingInvitation = $this->invitationRepository
                ->findPendingByCompanyAndEmail($company->id, $email);

            if ($pendingInvitation) {
                throw ValidationException::withMessages([
                    'email' => [
                        'An active invitation already exists for this email.'
                    ],
                ]);
            }

            // 6. Retrieve the company-scoped recruiter role.
            $recruiterRole = Role::query()
                ->where('name', 'recruiter')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->firstOrFail();

            // 7. Generate a secure invitation token.
            $plainToken = Str::random(64);

            // 8. Store the invitation using only the hashed token.
            $invitation = $this->invitationRepository->create([
                'company_id' => $company->id,
                'invited_by' => $inviter->id,
                'email' => $email,
                'role_id' => $recruiterRole->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addDays(7),
            ]);

            // Return both values for the email process.
            return [
                'invitation' => $invitation,
                'token' => $plainToken,
            ];
        });

        // 9. Send the invitation email after the transaction commits.
        try {
            $this->sendInvitationEmail(
                $result['invitation'],
                $result['token']
            );
        } catch (\Throwable $exception) {
            $result['invitation']->update([
                'revoked_at' => now(),
            ]);
            throw $exception;
        }

        // 10. Return the created invitation model.
        return $result['invitation'];
    }

    /**
     * Resend a recruiter invitation with a fresh, single-use token.
     */
    public function resendInvitation(
        Company $company,
        User $inviter,
        CompanyInvitation $invitation
    ): CompanyInvitation {
        $this->authorizeCompanyOwner($company, $inviter);
        $this->ensureInvitationBelongsToCompany($company, $invitation);

        $result = DB::transaction(function () use ($company, $invitation) {
            $pendingInvitation = $this->invitationRepository->findPendingById(
                $company->id,
                $invitation->id
            );

            if (!$pendingInvitation) {
                throw ValidationException::withMessages([
                    'invitation' => ['This invitation is no longer pending.'],
                ]);
            }

            $plainToken = Str::random(64);
            $pendingInvitation->token_hash = hash('sha256', $plainToken);
            $pendingInvitation->expires_at = now()->addDays(7);
            $this->invitationRepository->save($pendingInvitation);

            return [
                'invitation' => $pendingInvitation,
                'token' => $plainToken,
            ];
        });

        $this->sendInvitationEmail(
            $result['invitation'],
            $result['token']
        );

        return $result['invitation'];
    }

    /**
     * Revoke a pending recruiter invitation.
     */
    public function cancelInvitation(
        Company $company,
        User $inviter,
        CompanyInvitation $invitation
    ): void {
        $this->authorizeCompanyOwner($company, $inviter);
        $this->ensureInvitationBelongsToCompany($company, $invitation);

        DB::transaction(function () use ($company, $invitation) {
            $pendingInvitation = $this->invitationRepository->findPendingById(
                $company->id,
                $invitation->id
            );

            if (!$pendingInvitation) {
                throw ValidationException::withMessages([
                    'invitation' => ['This invitation is no longer pending.'],
                ]);
            }

            $pendingInvitation->revoked_at = now();
            $this->invitationRepository->save($pendingInvitation);
        });
    }


    /**
     * Accept a company recruiter invitation.
     *
     * Verifies the invitation token, authenticated user's email,
     * expiration and revocation status before adding the recruiter.
     */
    public function acceptInvitation(
        string $plainToken,
        User $user
    ): CompanyInvitation {

        return DB::transaction(function () use ($plainToken, $user) {

            // 1. Hash the received token to find the stored invitation.
            $tokenHash = hash('sha256', $plainToken);

            $invitation = $this->invitationRepository
                ->findByTokenHash($tokenHash);

            // 2. Ensure the invitation exists.
            if (!$invitation) {
                throw ValidationException::withMessages([
                    'token' => ['This invitation link is invalid.'],
                ]);
            }

            // 3. Prevent accepting an already accepted invitation.
            if ($invitation->accepted_at) {
                throw ValidationException::withMessages([
                    'token' => ['This invitation has already been accepted.'],
                ]);
            }

            // 4. Prevent accepting a revoked invitation.
            if ($invitation->revoked_at) {
                throw ValidationException::withMessages([
                    'token' => ['This invitation has been revoked.'],
                ]);
            }

            // 5. Check whether the invitation has expired.
            if ($this->invitationRepository->isExpired($invitation)) {
                throw ValidationException::withMessages([
                    'token' => ['This invitation has expired.'],
                ]);
            }

            // 6. Only the invited email address can accept.
            if (strtolower(trim($user->email)) !== strtolower(trim($invitation->email))) {
                throw new AuthorizationException(
                    'This invitation was sent to a different email address.'
                );
            }

            // 7. Prevent duplicate company membership.
            $alreadyMember = $invitation->company
                ->users()
                ->where('users.id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'token' => ['You are already a member of this company.'],
                ]);
            }

            // 8. Attach the recruiter to the company with the invited role.
            $invitation->company->users()->attach($user->id, [
                'role_id' => $invitation->role_id,
            ]);

            // 9. Mark the invitation as accepted.
            $invitation->accepted_at = now();
            $invitation->accepted_by = $user->id;

            $this->invitationRepository->save($invitation);

            // 10. Return the accepted invitation.
            return $invitation;
        });
    }

    private function authorizeCompanyOwner(Company $company, User $user): void
    {
        $ownerRoleId = Role::query()
            ->where('name', 'owner')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->value('id');

        $isOwner = $ownerRoleId && $company->users()
            ->where('users.id', $user->id)
            ->wherePivot('role_id', $ownerRoleId)
            ->exists();

        if (!$isOwner) {
            throw new AuthorizationException(
                'Only company owners can manage recruiter invitations.'
            );
        }
    }

    private function ensureInvitationBelongsToCompany(
        Company $company,
        CompanyInvitation $invitation
    ): void {
        if ((int) $invitation->company_id !== (int) $company->id) {
            abort(404);
        }
    }

    private function sendInvitationEmail(
        CompanyInvitation $invitation,
        string $plainToken
    ): void {
        $acceptUrl = rtrim(config('services.frontend_url'), '/')
            . '/invitations/accept?token=' . urlencode($plainToken);

        $invitation->load(['company', 'inviter']);

        Mail::to($invitation->email)->send(
            new CompanyRecruiterInvitationMail($invitation, $acceptUrl)
        );
    }

}

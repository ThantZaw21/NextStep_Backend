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
        protected CompanyInvitationRepository $invitationRepository,
        protected ActivityLogService $activityLogService,
        protected NotificationService $notificationService
    ) {
    }

    /**
     * Record recruiter invitation activities.
     */
    private function logInvitationActivity(
        CompanyInvitation $invitation,
        User $actor,
        string $action,
        string $description
    ): void {
        $invitation->loadMissing('company');

        $this->activityLogService->log([
            'company_id' => $invitation->company_id,
            'user_id' => $actor->id,
            'action' => $action,
            'module' => 'recruiters',
            'description' => $description,
            'subject_type' => $invitation::class,
            'subject_id' => $invitation->id,
            'properties' => [
                'invitation_id' => $invitation->id,
                'invitation_email' => $invitation->email,
                'company_name' => $invitation->company->name,
            ],
        ]);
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
     */
    public function inviteRecruiter(
        Company $company,
        User $inviter,
        string $email
    ): CompanyInvitation {
        $result = DB::transaction(function () use ($company, $inviter, $email) {

            $email = strtolower(trim($email));

            // Ensure the authenticated user owns this company.
            $this->authorizeCompanyOwner($company, $inviter);

            // Prevent inviting an existing company member.
            $alreadyMember = $company->users()
                ->whereRaw('LOWER(users.email) = ?', [$email])
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'email' => [
                        'This user is already a member of your company.',
                    ],
                ]);
            }

            // Prevent duplicate active invitations.
            $pendingInvitation = $this->invitationRepository
                ->findPendingByCompanyAndEmail($company->id, $email);

            if ($pendingInvitation) {
                throw ValidationException::withMessages([
                    'email' => [
                        'An active invitation already exists for this email.',
                    ],
                ]);
            }

            // Retrieve the company-scoped recruiter role.
            $recruiterRole = Role::query()
                ->where('name', 'recruiter')
                ->where('scope', 'company')
                ->where('guard_name', 'web')
                ->firstOrFail();

            // Generate a secure invitation token.
            $plainToken = Str::random(64);

            // Store only the hashed token.
            $invitation = $this->invitationRepository->create([
                'company_id' => $company->id,
                'invited_by' => $inviter->id,
                'email' => $email,
                'role_id' => $recruiterRole->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addDays(7),
            ]);

            return [
                'invitation' => $invitation,
                'token' => $plainToken,
            ];
        });

        // Send the invitation email after the transaction commits.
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

        // Log only after the invitation email succeeds.
        $this->logInvitationActivity(
            $result['invitation'],
            $inviter,
            'invited',
            "{$inviter->name} invited {$result['invitation']->email} to join {$company->name} as a recruiter."
        );

        $this->notifyInvitee($result['invitation'], $inviter);

        return $result['invitation'];
    }

    /**
     * Resend a recruiter invitation with a fresh token.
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
                    'invitation' => [
                        'This invitation is no longer pending.',
                    ],
                ]);
            }

            $plainToken = Str::random(64);

            $pendingInvitation->token_hash = hash(
                'sha256',
                $plainToken
            );

            $pendingInvitation->expires_at = now()->addDays(7);

            $this->invitationRepository->save($pendingInvitation);

            return [
                'invitation' => $pendingInvitation,
                'token' => $plainToken,
            ];
        });

        // Send the refreshed invitation email.
        $this->sendInvitationEmail(
            $result['invitation'],
            $result['token']
        );

        $this->logInvitationActivity(
            $result['invitation'],
            $inviter,
            'invitation_resent',
            "{$inviter->name} resent the recruiter invitation to {$result['invitation']->email}."
        );

        $this->notifyInvitee($result['invitation'], $inviter);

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

        DB::transaction(function () use ($company, $invitation, $inviter) {

            $pendingInvitation = $this->invitationRepository->findPendingById(
                $company->id,
                $invitation->id
            );

            if (!$pendingInvitation) {
                throw ValidationException::withMessages([
                    'invitation' => [
                        'This invitation is no longer pending.',
                    ],
                ]);
            }

            $pendingInvitation->revoked_at = now();

            $this->invitationRepository->save($pendingInvitation);

            // Record cancellation in the same transaction.
            $this->logInvitationActivity(
                $pendingInvitation,
                $inviter,
                'invitation_cancelled',
                "{$inviter->name} cancelled the recruiter invitation for {$pendingInvitation->email}."
            );
        });
    }

    /**
     * Accept a company recruiter invitation.
     */
    public function acceptInvitation(
        string $plainToken,
        User $user
    ): CompanyInvitation {

        return DB::transaction(function () use ($plainToken, $user) {

            // Find invitation using the hashed token.
            $tokenHash = hash('sha256', $plainToken);

            $invitation = $this->invitationRepository
                ->findByTokenHash($tokenHash);

            if (!$invitation) {
                throw ValidationException::withMessages([
                    'token' => [
                        'This invitation link is invalid.',
                    ],
                ]);
            }

            // Prevent accepting an already accepted invitation.
            if ($invitation->accepted_at) {
                throw ValidationException::withMessages([
                    'token' => [
                        'This invitation has already been accepted.',
                    ],
                ]);
            }

            // Prevent accepting a revoked invitation.
            if ($invitation->revoked_at) {
                throw ValidationException::withMessages([
                    'token' => [
                        'This invitation has been revoked.',
                    ],
                ]);
            }

            // Check expiration.
            if ($this->invitationRepository->isExpired($invitation)) {
                throw ValidationException::withMessages([
                    'token' => [
                        'This invitation has expired.',
                    ],
                ]);
            }

            // Only the invited email address can accept.
            if (
                strtolower(trim($user->email)) !==
                strtolower(trim($invitation->email))
            ) {
                throw new AuthorizationException(
                    'This invitation was sent to a different email address.'
                );
            }

            // Prevent duplicate company membership.
            $alreadyMember = $invitation->company
                ->users()
                ->where('users.id', $user->id)
                ->exists();

            if ($alreadyMember) {
                throw ValidationException::withMessages([
                    'token' => [
                        'You are already a member of this company.',
                    ],
                ]);
            }

            // Attach recruiter to the company.
            $invitation->company->users()->attach($user->id, [
                'role_id' => $invitation->role_id,
            ]);

            // Mark invitation as accepted.
            $invitation->accepted_at = now();
            $invitation->accepted_by = $user->id;

            $this->invitationRepository->save($invitation);

            // Record acceptance in the same transaction.
            $this->logInvitationActivity(
                $invitation,
                $user,
                'invitation_accepted',
                "{$user->name} accepted the recruiter invitation and joined {$invitation->company->name}."
            );

            return $invitation;
        });
    }

    /**
     * Ensure the user owns the company.
     */
    private function authorizeCompanyOwner(
        Company $company,
        User $user
    ): void {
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

    /**
     * Ensure invitation belongs to the specified company.
     */
    private function ensureInvitationBelongsToCompany(
        Company $company,
        CompanyInvitation $invitation
    ): void {
        if (
            (int) $invitation->company_id !==
            (int) $company->id
        ) {
            abort(404);
        }
    }

    /**
     * Send the recruiter invitation email.
     */
    private function sendInvitationEmail(
        CompanyInvitation $invitation,
        string $plainToken
    ): void {
        $acceptUrl = rtrim(config('services.frontend_url'), '/')
            . '/invitations/accept?token=' . urlencode($plainToken);

        $invitation->load(['company', 'inviter']);

        Mail::to($invitation->email)->queue(
            new CompanyRecruiterInvitationMail(
                $invitation,
                $acceptUrl
            )
        );
    }

    private function notifyInvitee(
        CompanyInvitation $invitation,
        User $inviter
    ): void {
        $recipient = User::query()
            ->whereRaw('LOWER(email) = ?', [
                strtolower(trim($invitation->email)),
            ])
            ->first();

        if ($recipient) {
            $this->notificationService->notifyRecruiterInvitation(
                $recipient,
                $invitation,
                $inviter
            );
        }
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InviteCompanyRecruiterRequest;
use App\Models\Company;
use App\Models\CompanyInvitation;
use App\Services\CompanyInvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CompanyInvitationController extends Controller
{
    public function __construct(
        protected CompanyInvitationService $invitationService
    ) {
    }


    /**
     * Retrieve pending invitations for a company.
     */
    public function pending(Company $company): JsonResponse
    {
        // Only the company owner can view pending invitations.
        $ownerRole = \App\Models\Role::query()
            ->where('name', 'owner')
            ->where('scope', 'company')
            ->where('guard_name', 'web')
            ->firstOrFail();

        $isOwner = $company->users()
            ->where('users.id', request()->user()->id)
            ->wherePivot('role_id', $ownerRole->id)
            ->exists();

        if (!$isOwner) {
            abort(403, 'Only company owners can view pending invitations.');
        }

        $invitations = $this->invitationService
            ->getPendingInvitations($company->id);

        return response()->json([
            'success' => true,
            'data' => [
                'invitations' => $invitations,
            ],
        ]);
    }

    /**
     * Send an invitation to a recruiter.
     */
    public function invite(
        InviteCompanyRecruiterRequest $request,
        Company $company
    ): JsonResponse {
        // Get the validated email address.
        $email = $request->validated()['email'];

        // Create the invitation and send the invitation email.
        $this->invitationService->inviteRecruiter(
            $company,
            $request->user(),
            $email
        );

        return response()->json([
            'success' => true,
            'message' => 'Recruiter invitation email queued for delivery.',
        ], 201);
    }

    /**
     * Resend a pending recruiter invitation.
     */
    public function resend(
        Request $request,
        Company $company,
        CompanyInvitation $invitation
    ): JsonResponse {
        $this->invitationService->resendInvitation(
            $company,
            $request->user(),
            $invitation
        );

        return response()->json([
            'success' => true,
            'message' => 'Recruiter invitation email queued for delivery.',
        ]);
    }

    /**
     * Cancel a pending recruiter invitation.
     */
    public function cancel(
        Request $request,
        Company $company,
        CompanyInvitation $invitation
    ): JsonResponse {
        $this->invitationService->cancelInvitation(
            $company,
            $request->user(),
            $invitation
        );

        return response()->json([
            'success' => true,
            'message' => 'Recruiter invitation cancelled successfully.',
        ]);
    }


    /**
     * Accept a company recruiter invitation.
     */
    public function accept(Request $request): JsonResponse
    {
        // Validate the invitation token received from the frontend.
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
        ]);

        // Accept the invitation for the authenticated user.
        $invitation = $this->invitationService->acceptInvitation(
            $validated['token'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'You have successfully joined the company.',
            'data' => [
                'company_id' => $invitation->company_id,
                'company_name' => $invitation->company->name,
                'role_id' => $invitation->role_id,
            ],
        ]);
    }

}
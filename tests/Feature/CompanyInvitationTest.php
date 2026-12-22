<?php

namespace Tests\Feature;

use App\Mail\CompanyRecruiterInvitationMail;
use App\Models\Company;
use App\Models\CompanyInvitation;
use App\Models\Role;
use App\Models\User;
use App\Services\CompanyInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompanyInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepting_an_invitation_assigns_the_recruiter_company_role(): void
    {
        [$company, $owner, $recruiter, $recruiterRole] = $this->createTeam();
        $token = Str::random(64);
        $invitation = $this->createInvitation($company, $owner, $recruiterRole, $recruiter->email, $token);

        $this->actingAs($recruiter, 'api')
            ->postJson('/api/v1/companies/invitations/accept', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('data.company_id', $company->id);

        $this->assertDatabaseHas('company_users', [
            'company_id' => $company->id,
            'user_id' => $recruiter->id,
            'role_id' => $recruiterRole->id,
        ]);

        $this->assertNotNull($invitation->fresh()->accepted_at);

        $this->actingAs($recruiter, 'api')
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.companies.0.role', 'recruiter');
    }

    public function test_resending_an_invitation_rotates_the_token_and_sends_a_new_email(): void
    {
        [$company, $owner, $recruiter, $recruiterRole] = $this->createTeam();
        $oldToken = Str::random(64);
        $invitation = $this->createInvitation(
            $company,
            $owner,
            $recruiterRole,
            $recruiter->email,
            $oldToken
        );
        Mail::fake();
        config(['services.frontend_url' => 'https://frontend.test']);

        app(CompanyInvitationService::class)->resendInvitation(
            $company,
            $owner,
            $invitation
        );

        $updatedInvitation = $invitation->fresh();
        $this->assertNotSame(hash('sha256', $oldToken), $updatedInvitation->token_hash);

        Mail::assertSent(
            CompanyRecruiterInvitationMail::class,
            function (CompanyRecruiterInvitationMail $mail) use ($updatedInvitation) {
                parse_str(parse_url($mail->acceptUrl, PHP_URL_QUERY), $query);

                return $mail->invitation->is($updatedInvitation)
                    && isset($query['token'])
                    && hash('sha256', $query['token']) === $updatedInvitation->token_hash;
            }
        );
    }

    public function test_cancelling_an_invitation_revokes_it(): void
    {
        [$company, $owner, $recruiter, $recruiterRole] = $this->createTeam();
        $invitation = $this->createInvitation(
            $company,
            $owner,
            $recruiterRole,
            $recruiter->email,
            Str::random(64)
        );

        app(CompanyInvitationService::class)->cancelInvitation(
            $company,
            $owner,
            $invitation
        );

        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    private function createTeam(): array
    {
        $ownerRole = Role::query()->create([
            'name' => 'owner',
            'scope' => 'company',
            'guard_name' => 'web',
        ]);
        $recruiterRole = Role::query()->create([
            'name' => 'recruiter',
            'scope' => 'company',
            'guard_name' => 'web',
        ]);
        $owner = User::factory()->create();
        $recruiter = User::factory()->create();
        $company = Company::query()->create([
            'name' => 'Example Company',
            'registration_number' => Str::upper(Str::random(12)),
        ]);

        $company->users()->attach($owner->id, ['role_id' => $ownerRole->id]);

        return [$company, $owner, $recruiter, $recruiterRole];
    }

    private function createInvitation(
        Company $company,
        User $owner,
        Role $recruiterRole,
        string $email,
        string $token
    ): CompanyInvitation {
        return CompanyInvitation::query()->create([
            'company_id' => $company->id,
            'invited_by' => $owner->id,
            'email' => $email,
            'role_id' => $recruiterRole->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(7),
        ]);
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Repositories\AdminUserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSuspensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_users_cannot_log_in_through_the_api(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertForbidden()
            ->assertJsonPath('code', 'USER_SUSPENDED');

        $this->assertCount(0, $user->tokens);
    }

    public function test_suspending_a_user_blocks_their_existing_api_session(): void
    {
        $user = User::factory()->create();

        app(AdminUserRepository::class)->updateUserStatus($user->id, false);

        $this->actingAs($user->refresh(), 'api')
            ->getJson('/api/v1/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'USER_SUSPENDED');
    }

    public function test_suspended_users_cannot_log_in_through_the_web_form(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertSessionHasErrors(['email' => 'Your account is suspended.']);

        $this->assertGuest();
    }

    public function test_suspending_an_authenticated_web_user_ends_their_session(): void
    {
        $user = User::factory()->create([
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Your account is suspended.']);

        $this->assertGuest();
    }
}

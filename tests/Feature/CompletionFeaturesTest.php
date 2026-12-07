<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CompletionFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_registration_sends_verification_and_returns_success(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Email User',
            'contact' => 'email-user@example.com',
            'state' => 'Lagos',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user', 'token']);

        $this->assertDatabaseHas('users', [
            'email' => 'email-user@example.com',
        ]);

        Notification::assertSentTo(User::where('email', 'email-user@example.com')->first(), VerifyEmail::class);
    }

    public function test_registration_resends_verification_for_existing_unverified_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create([
            'email' => 'email-user@example.com',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Email User',
            'contact' => 'email-user@example.com',
            'state' => 'Lagos',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'An account with this email is waiting for verification. We sent a new verification link; check your inbox, then log in.');

        $this->assertDatabaseCount('users', 1);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_does_not_resend_verification_for_verified_email(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'email-user@example.com',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Email User',
            'contact' => 'email-user@example.com',
            'state' => 'Lagos',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Email already registered.');

        Notification::assertNothingSent();
    }

    public function test_private_profile_is_hidden_from_other_users(): void
    {
        $owner = User::factory()->create([
            'privacy_settings' => ['showProfile' => false],
        ]);
        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/users/{$owner->id}");

        $response->assertForbidden();
    }

    public function test_user_can_create_an_escalation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/escalations', [
            'agency' => 'Consumer Protection',
            'reason' => 'Suspected price gouging',
            'details' => 'The reported price is far above the local average.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('escalation.reported_by', $user->id);
    }
}

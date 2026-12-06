<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompletionFeaturesTest extends TestCase
{
    use RefreshDatabase;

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

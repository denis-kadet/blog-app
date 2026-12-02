<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccessTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): User
    {
        $user = User::factory()->create(['admin' => false]);
        $this->actingAs($user, 'sanctum');

        return $user;
    }

    public function test_guest_cannot_list_users(): void
    {
        $this->getJson('/api_v1/users')->assertStatus(401);
    }

    public function test_regular_user_cannot_list_users(): void
    {
        $this->actingAsUser();

        $this->getJson('/api_v1/users')->assertStatus(403);
    }

    public function test_admin_can_list_users(): void
    {
        $this->actingAs(User::factory()->create(['admin' => true]), 'sanctum');

        $this->getJson('/api_v1/users')
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'data' => ['items']]);
    }

    public function test_user_can_view_own_profile(): void
    {
        $user = $this->actingAsUser();

        $this->getJson('/api_v1/users/' . $user->id)
            ->assertStatus(200)
            ->assertJsonPath('data.nickname', $user->nickname);
    }

    public function test_user_cannot_view_another_profile(): void
    {
        $this->actingAsUser();
        $other = User::factory()->create();

        $this->getJson('/api_v1/users/' . $other->id)->assertStatus(403);
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = $this->actingAsUser();

        $this->putJson('/api_v1/users/' . $user->id, ['firstname' => 'Ivan'])
            ->assertStatus(200)
            ->assertJsonPath('data.firstname', 'Ivan');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'firstname' => 'Ivan']);
    }

    public function test_user_cannot_update_another_profile(): void
    {
        $this->actingAsUser();
        $other = User::factory()->create(['firstname' => 'Original']);

        $this->putJson('/api_v1/users/' . $other->id, ['firstname' => 'Hacked'])
            ->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $other->id, 'firstname' => 'Original']);
    }

    public function test_user_cannot_escalate_to_admin_via_update(): void
    {
        $user = $this->actingAsUser();

        $this->putJson('/api_v1/users/' . $user->id, ['admin' => true, 'firstname' => 'Ivan'])
            ->assertStatus(200);

        $this->assertFalse($user->fresh()->admin);
    }

    public function test_password_change_requires_confirmation(): void
    {
        // Проверка утечек (uncompromised) ходит в сеть — в тестах подменяем верификатор.
        $this->app->instance(UncompromisedVerifier::class, new class implements UncompromisedVerifier {
            public function verify($data)
            {
                return true;
            }
        });

        $user = $this->actingAsUser();

        $this->putJson('/api_v1/users/' . $user->id, ['password' => 'NewPassword1!'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password_confirm');

        $this->putJson('/api_v1/users/' . $user->id, [
            'password' => 'NewPassword1!',
            'password_confirm' => 'NewPassword1!',
        ])->assertStatus(200);

        $this->assertTrue(\Hash::check('NewPassword1!', $user->fresh()->password));
    }

    public function test_user_cannot_delete_another_user(): void
    {
        $this->actingAsUser();
        $other = User::factory()->create();

        $this->deleteJson('/api_v1/users/' . $other->id)->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $other->id, 'deleted_at' => null]);
    }

    public function test_admin_can_delete_user(): void
    {
        $this->actingAs(User::factory()->create(['admin' => true]), 'sanctum');
        $other = User::factory()->create();

        $this->deleteJson('/api_v1/users/' . $other->id)->assertStatus(204);

        $this->assertSoftDeleted('users', ['id' => $other->id]);
    }
}

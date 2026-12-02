<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function validSignupPayload(array $overrides = []): array
    {
        return array_merge([
            'nickname' => 'JohnDoe123',
            'firstname' => 'John',
            'lastname' => 'Doe',
            'gender' => 'M',
            'birtday' => '1990-05-10',
            'email' => 'john@example.com',
            'telephone' => '79998887766',
            'password' => 'Vlad210(SD)',
            'password_confirm' => 'Vlad210(SD)',
        ], $overrides);
    }

    public function test_user_can_sign_up(): void
    {
        Notification::fake();

        $response = $this->postJson('/api_v1/signup', $this->validSignupPayload());

        $response->assertStatus(201)
            ->assertJsonStructure(['status', 'created', 'data', 'token']);

        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
    }

    public function test_sign_up_validates_unique_email(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'john@example.com']);

        $response = $this->postJson('/api_v1/signup', $this->validSignupPayload());

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_sign_up_rejects_mismatched_password_confirmation(): void
    {
        Notification::fake();

        $response = $this->postJson('/api_v1/signup', $this->validSignupPayload([
            'password_confirm' => 'AnotherPass1!',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password_confirm');
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => bcrypt('Password1!'),
        ]);

        $response = $this->postJson('/api_v1/login', [
            'email' => 'jane@example.com',
            'password' => 'Password1!',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['status', 'data' => ['user', 'token']]);

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_login_with_wrong_password_is_forbidden(): void
    {
        User::factory()->create([
            'email' => 'jane@example.com',
            'password' => bcrypt('Password1!'),
        ]);

        $response = $this->postJson('/api_v1/login', [
            'email' => 'jane@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('apiToken')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api_v1/logout');

        $response->assertStatus(205);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}

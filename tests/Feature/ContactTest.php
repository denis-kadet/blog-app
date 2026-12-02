<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Notifications\ContactNotification;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_stores_contact_and_notifies(): void
    {
        Notification::fake();

        $response = $this->postJson('/api_v1/contacts', [
            'firstname' => 'Ivan',
            'lastname' => 'Petrov',
            'email' => 'ivan@example.com',
            'telephone' => '79998887766',
            'descr' => 'Хочу сайт',
            'services' => json_encode(['site']),
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('contacts', ['email' => 'ivan@example.com']);
        Notification::assertSentOnDemand(ContactNotification::class);
    }

    public function test_contact_form_validates_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api_v1/contacts', [
            'firstname' => 'Ivan',
            'email' => 'not-an-email',
            'telephone' => '79998887766',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_contact_form_validates_phone(): void
    {
        Notification::fake();

        $response = $this->postJson('/api_v1/contacts', [
            'firstname' => 'Ivan',
            'email' => 'ivan@example.com',
            'telephone' => 'abc',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('telephone');
    }
}

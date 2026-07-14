<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_notification(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        $response = $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Hello, this is a test notification!',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id', 'status']);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Hello, this is a test notification!',
            'status' => 'processing',
        ]);
    }

    public function test_cannot_create_notification_with_invalid_channel(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'channel' => 'sms',
            'message' => 'Test',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['channel']);
    }

    public function test_cannot_create_notification_with_long_message(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/notifications', [
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => str_repeat('a', 501),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }

    public function test_can_get_notification_status(): void
    {
        $user = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test',
            'status' => 'sent',
        ]);

        $response = $this->getJson("/api/notifications/{$notification->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $notification->id,
                'status' => 'sent',
                'message' => 'Test',
            ]);
    }

    public function test_returns_404_for_nonexistent_notification(): void
    {
        $response = $this->getJson('/api/notifications/99999');

        $response->assertStatus(404);
    }

    public function test_can_get_user_notification_history(): void
    {
        $user = User::factory()->create();

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test 1',
            'status' => 'sent',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'telegram',
            'message' => 'Test 2',
            'status' => 'error',
            'error_message' => 'Failed',
        ]);

        $response = $this->getJson("/api/users/{$user->id}/notifications/history");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_filter_history_by_channel(): void
    {
        $user = User::factory()->create();

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test 1',
            'status' => 'sent',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'telegram',
            'message' => 'Test 2',
            'status' => 'sent',
        ]);

        $response = $this->getJson("/api/users/{$user->id}/notifications/history?channel=email");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_can_filter_history_by_status(): void
    {
        $user = User::factory()->create();

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test 1',
            'status' => 'sent',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'telegram',
            'message' => 'Test 2',
            'status' => 'error',
            'error_message' => 'Failed',
        ]);

        $response = $this->getJson("/api/users/{$user->id}/notifications/history?status=error");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_can_get_statistics(): void
    {
        $user = User::factory()->create();

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test 1',
            'status' => 'sent',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'telegram',
            'message' => 'Test 2',
            'status' => 'error',
            'error_message' => 'Failed',
        ]);

        $response = $this->getJson("/api/users/{$user->id}/notifications/statistics");

        $response->assertStatus(200)
            ->assertJson([
                'total' => 2,
                'sent' => 1,
                'error' => 1,
                'processing' => 0,
            ]);
    }
}

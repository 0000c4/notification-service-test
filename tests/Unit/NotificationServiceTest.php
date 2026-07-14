<?php

namespace Tests\Unit;

use App\Models\Notification;
use App\Models\User;
use App\Services\ChannelManager;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NotificationService $notificationService;

    protected function setUp(): void
    {
        parent::setUp();

        $channelManager = $this->app->make(ChannelManager::class);
        $this->notificationService = new NotificationService($channelManager);
    }

    public function test_create_notification(): void
    {
        $user = User::factory()->create();

        $notification = $this->notificationService->create(
            userId: $user->id,
            channel: 'email',
            message: 'Test message',
        );

        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertEquals($user->id, $notification->user_id);
        $this->assertEquals('email', $notification->channel);
        $this->assertEquals('Test message', $notification->message);
        $this->assertEquals('processing', $notification->status);
    }

    public function test_create_notification_throws_exception_for_long_message(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Message must not exceed 500 characters.');

        $this->notificationService->create(
            userId: 1,
            channel: 'email',
            message: str_repeat('a', 501),
        );
    }

    public function test_send_notification_success(): void
    {
        $user = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test',
            'status' => 'processing',
        ]);

        $this->notificationService->send($notification);

        $notification->refresh();
        $this->assertEquals('sent', $notification->status);
        $this->assertEquals(1, $notification->attempts);
    }

    public function test_send_notification_with_invalid_channel(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $user = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $user->id,
            'channel' => 'invalid_channel',
            'message' => 'Test',
            'status' => 'processing',
        ]);

        $this->notificationService->send($notification);
    }

    public function test_get_statistics(): void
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

        Notification::create([
            'user_id' => $user->id,
            'channel' => 'email',
            'message' => 'Test 3',
            'status' => 'processing',
        ]);

        $stats = $this->notificationService->getStatistics($user->id);

        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(1, $stats['sent']);
        $this->assertEquals(1, $stats['error']);
        $this->assertEquals(1, $stats['processing']);
    }

    public function test_get_statistics_with_channel_filter(): void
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

        $stats = $this->notificationService->getStatistics($user->id, channel: 'email');

        $this->assertEquals(1, $stats['total']);
        $this->assertEquals(1, $stats['sent']);
    }
}

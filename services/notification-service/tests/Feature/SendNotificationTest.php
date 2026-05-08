<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Notification;
use App\Notifications\Actions\SendNotificationAction;
use App\Notifications\DTO\SendNotificationDTO;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('send notification creates notification record', function (): void {
    $action = app(SendNotificationAction::class);

    $dto = new SendNotificationDTO(
        userId: 'user-uuid-123',
        type: 'order_created',
        channel: 'email',
        subject: 'Test Notification',
        body: 'This is a test notification body',
    );

    $notification = $action->execute($dto);

    expect($notification)->toBeInstanceOf(Notification::class);
    expect($notification->user_id)->toBe('user-uuid-123');
    expect($notification->type)->toBe('order_created');
    expect($notification->channel)->toBe('email');
    expect($notification->subject)->toBe('Test Notification');
    expect($notification->body)->toBe('This is a test notification body');
    expect($notification->status)->toBe(Notification::STATUS_PENDING);
});

test('notification can be marked as sent', function (): void {
    $notification = Notification::create([
        'user_id' => 'user-uuid-123',
        'type' => 'order_created',
        'channel' => 'email',
        'subject' => 'Test',
        'body' => 'Test body',
        'status' => Notification::STATUS_PENDING,
    ]);

    $notification->markAsSent();

    expect($notification->fresh()->status)->toBe(Notification::STATUS_SENT);
    expect($notification->fresh()->sent_at)->not()->toBeNull();
});

test('notification can be marked as failed', function (): void {
    $notification = Notification::create([
        'user_id' => 'user-uuid-123',
        'type' => 'order_created',
        'channel' => 'sms',
        'subject' => 'Test',
        'body' => 'Test body',
        'status' => Notification::STATUS_PENDING,
    ]);

    $notification->markAsFailed();

    expect($notification->fresh()->status)->toBe(Notification::STATUS_FAILED);
});

test('get notifications returns user notifications ordered by created_at desc', function (): void {
    Notification::create([
        'user_id' => 'user-1',
        'type' => 'order_created',
        'channel' => 'email',
        'subject' => 'First',
        'body' => 'First body',
        'status' => Notification::STATUS_SENT,
        'created_at' => now()->subHour(),
    ]);

    Notification::create([
        'user_id' => 'user-1',
        'type' => 'payment_processed',
        'channel' => 'sms',
        'subject' => 'Second',
        'body' => 'Second body',
        'status' => Notification::STATUS_PENDING,
    ]);

    Notification::create([
        'user_id' => 'user-2',
        'type' => 'order_created',
        'channel' => 'push',
        'subject' => 'Other user',
        'body' => 'Other body',
        'status' => Notification::STATUS_PENDING,
    ]);

    $action = app(\App\Notifications\Actions\GetNotificationsAction::class);
    $notifications = $action->execute('user-1');

    expect($notifications)->toHaveCount(2);
    expect($notifications->first()->subject)->toBe('Second');
});

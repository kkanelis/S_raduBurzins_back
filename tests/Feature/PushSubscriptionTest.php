<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_a_device_again_moves_its_subscription_to_the_current_user(): void
    {
        $previousUser = User::factory()->create(['is_approved' => true]);
        $currentUser = User::factory()->create(['is_approved' => true]);
        $endpoint = 'https://push.example.test/subscription/device-1';
        $payload = [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'public-key',
                'auth' => 'auth-token',
            ],
            'contentEncoding' => 'aes128gcm',
        ];

        $this->actingAs($previousUser)
            ->postJson('/api/push-subscriptions', $payload)
            ->assertOk();

        $this->actingAs($currentUser)
            ->postJson('/api/push-subscriptions', $payload)
            ->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint_hash' => hash('sha256', $endpoint),
            'user_id' => $currentUser->getKey(),
        ]);
        $this->assertDatabaseMissing('push_subscriptions', [
            'endpoint_hash' => hash('sha256', $endpoint),
            'user_id' => $previousUser->getKey(),
        ]);
    }
}

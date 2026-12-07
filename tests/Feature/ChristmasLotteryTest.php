<?php

namespace Tests\Feature;

use App\Models\ChristmasLottery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChristmasLotteryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unselected_user_cannot_access_the_christmas_lottery(): void
    {
        $user = User::factory()->create(['is_approved' => true]);

        $this->actingAs($user)
            ->getJson('/api/christmas-lottery')
            ->assertForbidden();
    }

    public function test_selected_user_can_access_only_their_own_assignment(): void
    {
        $selectedUser = User::factory()->create(['is_approved' => true]);
        $recipient = User::factory()->create(['is_approved' => true]);
        $otherUser = User::factory()->create(['is_approved' => true]);
        $otherRecipient = User::factory()->create(['is_approved' => true]);

        ChristmasLottery::query()->create([
            'user_id' => $selectedUser->getKey(),
            'giving_to_user_id' => $recipient->getKey(),
            'year' => now()->year,
        ]);
        ChristmasLottery::query()->create([
            'user_id' => $otherUser->getKey(),
            'giving_to_user_id' => $otherRecipient->getKey(),
            'year' => now()->year,
        ]);

        $this->actingAs($selectedUser)
            ->getJson('/api/christmas-lottery')
            ->assertOk()
            ->assertJsonCount(1, 'assignments')
            ->assertJsonPath('assignments.0.giver.id', $selectedUser->getKey())
            ->assertJsonPath('assignments.0.recipient.id', $recipient->getKey())
            ->assertJsonMissing(['id' => $otherUser->getKey()]);
    }
}

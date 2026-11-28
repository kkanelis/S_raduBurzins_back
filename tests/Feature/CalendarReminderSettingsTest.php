<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarReminderSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_disable_and_enable_calendar_reminders(): void
    {
        $user = User::factory()->create(['is_approved' => true]);
        $this->actingAs($user)
            ->patchJson('/api/user/calendar-reminders', ['calendar_reminders_enabled' => false])
            ->assertOk()
            ->assertExactJson(['calendar_reminders_enabled' => false]);

        $this->assertFalse($user->fresh()->calendar_reminders_enabled);

        $this->patchJson('/api/user/calendar-reminders', ['calendar_reminders_enabled' => true])
            ->assertOk()
            ->assertExactJson(['calendar_reminders_enabled' => true]);
    }
}

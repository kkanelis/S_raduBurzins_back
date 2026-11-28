<?php

namespace Tests\Feature;

use App\Models\Nameday;
use App\Models\SpecialDay;
use App\Models\Surnameday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarMonthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_month_response_matches_all_registered_given_names_and_groups_family_surnames(): void
    {
        $currentUser = User::factory()->create([
            'first_name' => 'Jānis Pēteris',
            'last_name' => 'Grundmanis',
            'is_approved' => true,
        ]);
        $relative = User::factory()->create([
            'first_name' => 'Anna',
            'last_name' => 'Grundmane',
            'is_approved' => true,
        ]);
        $unapproved = User::factory()->create([
            'first_name' => 'Jānis',
            'last_name' => 'Grundmanis',
        ]);

        Nameday::create([
            'date' => '02-13',
            'names' => ['Jānis', 'Pēteris', 'Anna', 'Zane'],
        ]);
        Surnameday::create([
            'date' => '02-13',
            'surnames' => ['Grundmaņi', 'Bērziņi'],
        ]);

        $day = $this->actingAs($currentUser)
            ->getJson('/api/calendar/month?year=2026&month=2')
            ->assertOk()
            ->json('days')['2026-02-13'];

        $this->assertSame(['Jānis', 'Pēteris', 'Anna', 'Zane'], $day['name_days']);
        $this->assertSame(['Grundmaņi', 'Bērziņi'], $day['surname_days']);
        $this->assertCount(3, $day['family_name_days']);

        $janis = collect($day['family_name_days'])->firstWhere('name', 'Jānis');
        $peteris = collect($day['family_name_days'])->firstWhere('name', 'Pēteris');
        $this->assertSame($currentUser->getKey(), $janis['members'][0]['id']);
        $this->assertTrue($janis['members'][0]['is_me']);
        $this->assertSame('Pēteris', $peteris['members'][0]['matched_name']);

        $this->assertCount(1, $day['family_surname_days']);
        $this->assertSame(
            [$currentUser->getKey(), $relative->getKey()],
            collect($day['family_surname_days'][0]['members'])->pluck('id')->sort()->values()->all(),
        );
        $this->assertNotContains(
            $unapproved->getKey(),
            collect($day['family_surname_days'][0]['members'])->pluck('id')->all(),
        );
    }

    public function test_month_response_returns_age_turning_without_exposing_full_birth_date(): void
    {
        $user = User::factory()->create([
            'date_of_birth' => '2000-02-29',
            'is_approved' => true,
        ]);

        $day = $this->actingAs($user)
            ->getJson('/api/calendar/month?year=2024&month=2')
            ->assertOk()
            ->json('days')['2024-02-29'];

        $this->assertSame(24, $day['birthdays'][0]['age_turning']);
        $this->assertTrue($day['birthdays'][0]['is_me']);
        $this->assertArrayNotHasKey('date_of_birth', $day['birthdays'][0]);

        $nonLeapMonth = $this->getJson('/api/calendar/month?year=2025&month=2')
            ->assertOk()
            ->json('days');
        $this->assertArrayNotHasKey('2025-02-29', $nonLeapMonth);
    }

    public function test_month_response_includes_public_and_shared_events_but_not_private_unshared_events(): void
    {
        $currentUser = User::factory()->create(['is_approved' => true]);
        $otherUser = User::factory()->create(['is_approved' => true]);

        SpecialDay::create([
            'user_id' => $otherUser->getKey(),
            'title' => 'Publisks pasākums',
            'date' => '2025-03-05',
            'repeats' => true,
            'is_public' => true,
        ]);
        SpecialDay::create([
            'user_id' => $otherUser->getKey(),
            'title' => 'Dalīts pasākums',
            'date' => '2026-03-06',
            'repeats' => false,
            'is_public' => false,
            'shared_with_user_ids' => [$currentUser->getKey()],
        ]);
        SpecialDay::create([
            'user_id' => $otherUser->getKey(),
            'title' => 'Privāts pasākums',
            'date' => '2026-03-07',
            'repeats' => false,
            'is_public' => false,
            'shared_with_user_ids' => [],
        ]);

        $days = $this->actingAs($currentUser)
            ->getJson('/api/calendar/month?year=2026&month=3')
            ->assertOk()
            ->json('days');

        $this->assertSame('Publisks pasākums', $days['2026-03-05']['events'][0]['title']);
        $this->assertSame('Dalīts pasākums', $days['2026-03-06']['events'][0]['title']);
        $this->assertSame([], $days['2026-03-07']['events']);
    }
}

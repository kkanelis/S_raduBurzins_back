<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\SpecialDay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_album_is_forbidden_to_another_user_and_shared_album_is_visible(): void
    {
        $owner = User::factory()->create(['is_approved' => true]);
        $other = User::factory()->create(['is_approved' => true]);
        $shared = User::factory()->create(['is_approved' => true]);
        $album = Album::create([
            'user_id' => $owner->id,
            'title' => 'Privāts albums',
            'is_public' => false,
            'shared_with_user_ids' => [$shared->id],
        ]);

        $this->actingAs($other)->getJson("/api/albums/$album->id")->assertForbidden();
        $this->actingAs($shared)->getJson("/api/albums/$album->id")->assertOk();
    }

    public function test_stranger_cannot_edit_or_delete_special_day(): void
    {
        $owner = User::factory()->create(['is_approved' => true]);
        $other = User::factory()->create(['is_approved' => true]);
        $event = SpecialDay::create([
            'user_id' => $owner->id,
            'title' => 'Ģimenes pasākums',
            'date' => '2026-12-24',
            'is_public' => false,
        ]);

        $this->actingAs($other)->putJson("/api/special-days/$event->id", ['title' => 'Izmainīts'])->assertForbidden();
        $this->actingAs($other)->deleteJson("/api/special-days/$event->id")->assertForbidden();
    }

    public function test_unapproved_user_is_forbidden_and_unapproved_profile_media_is_not_found(): void
    {
        $user = User::factory()->create([
            'is_approved' => false,
            'avatar_path' => 'avatars/unapproved.png',
        ]);
        Storage::fake('private');

        $this->actingAs($user)->getJson('/api/profile')->assertForbidden();
        $approvedCaller = User::factory()->create(['is_approved' => true]);
        $this->actingAs($approvedCaller)->getJson("/api/users/$user->id/avatar")->assertNotFound();
    }

    public function test_password_reset_unknown_email_returns_same_message_as_known_email(): void
    {
        $known = User::factory()->create(['email' => 'known@example.com']);
        $knownResponse = $this->postJson('/api/forgot-password', ['email' => $known->email]);
        $unknownResponse = $this->postJson('/api/forgot-password', ['email' => 'unknown@example.com']);

        $knownResponse->assertOk();
        $unknownResponse->assertOk();
        $this->assertSame($knownResponse->json('message'), $unknownResponse->json('message'));
    }

    public function test_password_change_requires_current_password_and_revokes_other_tokens(): void
    {
        $user = User::factory()->create([
            'is_approved' => true,
            'password' => Hash::make('OldPassword1!'),
        ]);
        $current = $user->createToken('current');
        $other = $user->createToken('other');

        $this->withToken($current->plainTextToken)
            ->putJson('/api/user/password', [
                'current_password' => 'OldPassword1!',
                'password' => 'NewPassword1!',
                'password_confirmation' => 'NewPassword1!',
            ])
            ->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $other->accessToken->id]);
    }

    public function test_user_status_contains_only_safe_birthday_fields(): void
    {
        $user = User::factory()->create([
            'is_approved' => true,
            'date_of_birth' => '1990-11-30',
        ]);

        $response = $this->actingAs($user)->getJson('/api/users/status')->assertOk();
        $data = collect($response->json('users'))->firstWhere('id', $user->id);

        $this->assertEqualsCanonicalizing(
            ['id', 'first_name', 'last_name', 'birthday'],
            array_keys($data),
        );
    }
}

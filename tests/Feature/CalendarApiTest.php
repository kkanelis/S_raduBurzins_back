<?php

namespace Tests\Feature;

use App\Models\Nameday;
use App\Models\User;
use App\Models\Surnameday;
use Database\Seeders\NamedaySeeder;
use Database\Seeders\SurnamedaySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CalendarApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_api_returns_nameday_data(): void
    {
        $user = User::factory()->create(['is_approved' => true]);
        Nameday::create([
            'date' => '10-17',
            'names' => ['Līga', 'Ligita'],
        ]);

        $this->actingAs($user)
            ->getJson('/api/namedays')
            ->assertOk()
            ->assertJsonFragment([
                'date' => '10-17',
                'names' => ['Līga', 'Ligita'],
            ]);
    }

    public function test_calendar_seeders_can_be_run_repeatedly_without_duplicate_dates(): void
    {
        $namedays = json_decode(File::get(database_path('seeders/Namedays.json')), true);
        $surnamedays = json_decode(File::get(database_path('seeders/Surnameday.json')), true);

        $this->seed(NamedaySeeder::class);
        $this->seed(SurnamedaySeeder::class);
        $this->seed(NamedaySeeder::class);
        $this->seed(SurnamedaySeeder::class);

        $this->assertSame(count($namedays), Nameday::query()->count());
        $this->assertSame(count($surnamedays), Surnameday::query()->count());
        $this->assertSame(count($namedays), Nameday::query()->distinct('date')->count('date'));
        $this->assertSame(count($surnamedays), Surnameday::query()->distinct('date')->count('date'));
    }

    public function test_approved_user_profile_matches_surname_inflection(): void
    {
        $user = User::factory()->create([
            'is_approved' => true,
            'last_name' => 'Grundmanis',
        ]);

        Surnameday::create(['date' => '12-18', 'surnames' => ['Grundmaņi']]);

        Surnameday::create(['date' => '10-03', 'surnames' => ['Grundāni', 'Grundes']]);

        $response = $this->actingAs($user)->getJson('/api/users')->assertOk();
        $profile = collect($response->json())->firstWhere('id', $user->id);
        $surnameDates = collect($profile['surnamedays'])->pluck('date')->all();

        $this->assertContains('12-18', $surnameDates);
        $this->assertNotContains('10-03', $surnameDates);
    }

    public function test_profile_matches_plural_surname_endings(): void
    {
        $aunina = User::factory()->create(['is_approved' => true, 'last_name' => 'Auniņa']);
        $berzina = User::factory()->create(['is_approved' => true, 'last_name' => 'Bērziņa']);
        $lice = User::factory()->create(['is_approved' => true, 'last_name' => 'Līce']);
        $gulbis = User::factory()->create(['is_approved' => true, 'last_name' => 'Gulbis']);

        Surnameday::create(['date' => '02-13', 'surnames' => ['Auniņi']]);
        Surnameday::create(['date' => '03-14', 'surnames' => ['Bērziņi']]);
        Surnameday::create(['date' => '04-15', 'surnames' => ['Līči']]);
        Surnameday::create(['date' => '06-18', 'surnames' => ['Gulbji']]);

        $response = $this->actingAs($aunina)->getJson('/api/users')->assertOk();
        $profiles = collect($response->json());

        $this->assertContains('02-13', collect($profiles->firstWhere('id', $aunina->id)['surnamedays'])->pluck('date')->all());
        $this->assertContains('03-14', collect($profiles->firstWhere('id', $berzina->id)['surnamedays'])->pluck('date')->all());
        $this->assertContains('04-15', collect($profiles->firstWhere('id', $lice->id)['surnamedays'])->pluck('date')->all());
        $this->assertContains('06-18', collect($profiles->firstWhere('id', $gulbis->id)['surnamedays'])->pluck('date')->all());
    }

    public function test_unknown_names_use_fallback_calendar_dates(): void
    {
        $user = User::factory()->create([
            'is_approved' => true,
            'first_name' => 'NekadNeatrasts',
            'last_name' => 'Zvaigznīte',
        ]);

        Nameday::create([
            'date' => '05-22',
            'names' => ['Emīlija', 'Visu neparasto un kalendāros neierakstīto vārdu diena'],
        ]);
        Surnameday::create([
            'date' => '08-03',
            'surnames' => ['Letiņi', 'Augusti'],
        ]);

        $response = $this->actingAs($user)->getJson('/api/users')->assertOk();
        $profile = collect($response->json())->firstWhere('id', $user->id);

        $this->assertSame([['name' => 'NekadNeatrasts', 'date' => '05-22']], $profile['namedays']);
        $this->assertSame([['name' => 'Zvaigznīte', 'date' => '08-03']], $profile['surnamedays']);
    }
}
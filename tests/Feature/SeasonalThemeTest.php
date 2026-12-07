<?php

namespace Tests\Feature;

use App\Models\SeasonalTheme;
use App\Services\SeasonalThemeResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeasonalThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00', 'Europe/Riga'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_site_theme_api_is_public_and_returns_null_when_no_theme_is_active(): void
    {
        $this->getJson('/api/site-theme')
            ->assertOk()
            ->assertExactJson(['theme' => null])
            ->assertHeader('Cache-Control', 'max-age=60, public');
    }

    public function test_site_theme_api_returns_only_public_theme_data_and_next_countdown_date(): void
    {
        SeasonalTheme::query()->where('key', 'christmas')->update([
            'mode' => 'on',
            'snow_enabled' => false,
        ]);

        $response = $this->getJson('/api/site-theme')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=60, public')
            ->assertJsonPath('theme.key', 'christmas')
            ->assertJsonPath('theme.name', 'Ziemassvētki')
            ->assertJsonPath('theme.snow', false)
            ->assertJsonPath('theme.countdown.label', 'Līdz Ziemassvētkiem')
            ->assertJsonPath('theme.countdown.target_date', '2026-12-24');

        $this->assertSame(
            ['key', 'name', 'snow', 'banner_title', 'banner_text', 'countdown'],
            array_keys($response->json('theme')),
        );
        $this->assertSame(['label', 'target_date'], array_keys($response->json('theme.countdown')));
    }

    public function test_active_theme_resolution_prefers_forced_mode_then_highest_priority(): void
    {
        SeasonalTheme::query()->where('key', 'christmas')->update([
            'mode' => 'auto',
            'auto_start' => '12-01',
            'auto_end' => '01-06',
            'priority' => 100,
        ]);

        $forced = SeasonalTheme::query()->create([
            'key' => 'lieldienas',
            'name' => 'Lieldienas',
            'mode' => 'on',
            'banner_title' => 'Priecīgas Lieldienas',
            'priority' => 2,
        ]);
        $highestForced = SeasonalTheme::query()->create([
            'key' => 'helovins',
            'name' => 'Helovīns',
            'mode' => 'on',
            'banner_title' => 'Helovīns',
            'priority' => 3,
        ]);

        $this->assertTrue(app(SeasonalThemeResolver::class)->current()->is($highestForced));
        $this->assertFalse(app(SeasonalThemeResolver::class)->current()->is($forced));
    }

    public function test_active_theme_resolution_uses_priority_for_automatic_themes(): void
    {
        SeasonalTheme::query()->create([
            'key' => 'lieldienas',
            'name' => 'Lieldienas',
            'mode' => 'auto',
            'auto_start' => '12-01',
            'auto_end' => '01-06',
            'banner_title' => 'Lieldienas',
            'priority' => 1,
        ]);
        $highestPriority = SeasonalTheme::query()->create([
            'key' => 'janu',
            'name' => 'Jāņi',
            'mode' => 'auto',
            'auto_start' => '12-01',
            'auto_end' => '01-06',
            'banner_title' => 'Jāņi',
            'priority' => 2,
        ]);

        $this->assertTrue(app(SeasonalThemeResolver::class)->current()->is($highestPriority));
    }

    public function test_countdown_date_rolls_forward_after_this_years_target(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', 'Europe/Riga'));
        SeasonalTheme::query()->where('key', 'christmas')->update(['mode' => 'on']);

        $this->getJson('/api/site-theme')
            ->assertOk()
            ->assertJsonPath('theme.countdown.target_date', '2027-12-24');
    }

    public function test_saving_a_theme_invalidates_the_cached_current_theme(): void
    {
        $resolver = app(SeasonalThemeResolver::class);
        $this->assertNull($resolver->current());

        $theme = SeasonalTheme::query()->where('key', 'christmas')->firstOrFail();
        $theme->mode = 'on';
        $theme->save();

        $this->assertTrue($resolver->current()->is($theme));
    }
}

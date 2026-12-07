<?php

namespace Tests\Unit;

use App\Models\SeasonalTheme;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class SeasonalThemeTest extends TestCase
{
    public function test_on_and_off_modes_are_unconditional(): void
    {
        $date = CarbonImmutable::parse('2026-06-15', 'Europe/Riga');

        $this->assertTrue((new SeasonalTheme(['mode' => 'on']))->isActiveOn($date));
        $this->assertFalse((new SeasonalTheme(['mode' => 'off']))->isActiveOn($date));
    }

    public function test_auto_mode_includes_start_and_end_dates(): void
    {
        $theme = new SeasonalTheme([
            'mode' => 'auto',
            'auto_start' => '03-01',
            'auto_end' => '03-31',
        ]);

        $this->assertTrue($theme->isActiveOn(CarbonImmutable::parse('2026-03-01', 'Europe/Riga')));
        $this->assertTrue($theme->isActiveOn(CarbonImmutable::parse('2026-03-31', 'Europe/Riga')));
        $this->assertFalse($theme->isActiveOn(CarbonImmutable::parse('2026-02-28', 'Europe/Riga')));
        $this->assertFalse($theme->isActiveOn(CarbonImmutable::parse('2026-04-01', 'Europe/Riga')));
    }

    public function test_auto_mode_supports_an_interval_across_new_year(): void
    {
        $theme = new SeasonalTheme([
            'mode' => 'auto',
            'auto_start' => '12-01',
            'auto_end' => '01-06',
        ]);

        $this->assertTrue($theme->isActiveOn(CarbonImmutable::parse('2026-12-01', 'Europe/Riga')));
        $this->assertTrue($theme->isActiveOn(CarbonImmutable::parse('2027-01-06', 'Europe/Riga')));
        $this->assertFalse($theme->isActiveOn(CarbonImmutable::parse('2027-01-07', 'Europe/Riga')));
        $this->assertFalse($theme->isActiveOn(CarbonImmutable::parse('2026-11-30', 'Europe/Riga')));
    }

    public function test_auto_mode_evaluates_dates_in_the_application_timezone(): void
    {
        $theme = new SeasonalTheme([
            'mode' => 'auto',
            'auto_start' => '12-01',
            'auto_end' => '01-06',
        ]);

        $this->assertTrue($theme->isActiveOn(CarbonImmutable::parse('2026-11-30 23:30:00', 'UTC')));
    }
}

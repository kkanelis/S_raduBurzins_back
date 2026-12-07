<?php

namespace App\Services;

use App\Models\SeasonalTheme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

class SeasonalThemeResolver
{
    private const CACHE_TTL_SECONDS = 300;

    public function current(): ?SeasonalTheme
    {
        $today = CarbonImmutable::today(config('app.timezone', 'Europe/Riga'));

        $cached = Cache::remember(
            $this->cacheKey($today),
            now()->addSeconds(self::CACHE_TTL_SECONDS),
            function () use ($today): array {
                $forcedTheme = SeasonalTheme::query()
                    ->where('mode', 'on')
                    ->orderByDesc('priority')
                    ->orderBy('id')
                    ->first();

                if ($forcedTheme) {
                    return ['theme' => $forcedTheme];
                }

                $automaticTheme = SeasonalTheme::query()
                    ->where('mode', 'auto')
                    ->orderByDesc('priority')
                    ->orderBy('id')
                    ->get()
                    ->first(fn (SeasonalTheme $theme): bool => $theme->isActiveOn($today));

                return ['theme' => $automaticTheme];
            },
        );

        return $cached['theme'];
    }

    public function forgetCurrent(): void
    {
        $today = CarbonImmutable::today(config('app.timezone', 'Europe/Riga'));
        Cache::forget($this->cacheKey($today));
    }

    private function cacheKey(CarbonImmutable $date): string
    {
        return 'seasonal-themes.current.'.$date->toDateString();
    }
}

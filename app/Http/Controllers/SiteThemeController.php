<?php

namespace App\Http\Controllers;

use App\Services\SeasonalThemeResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class SiteThemeController extends Controller
{
    public function __invoke(SeasonalThemeResolver $resolver): JsonResponse
    {
        $theme = $resolver->current();

        if (! $theme) {
            return $this->cacheableResponse(['theme' => null]);
        }

        return $this->cacheableResponse([
            'theme' => [
                'key' => $theme->key,
                'name' => $theme->name,
                'snow' => $theme->snow_enabled,
                'banner_title' => $theme->banner_title,
                'banner_text' => $theme->banner_text,
                'countdown' => [
                    'label' => $theme->countdown_label,
                    'target_date' => $this->nextTargetDate($theme->countdown_target),
                ],
            ],
        ]);
    }

    private function cacheableResponse(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'public, max-age=60');
    }

    private function nextTargetDate(?string $target): ?string
    {
        if (! $target || ! preg_match('/^(\d{2})-(\d{2})$/', $target, $matches)) {
            return null;
        }

        $month = (int) $matches[1];
        $day = (int) $matches[2];
        if (! checkdate($month, $day, 2000)) {
            return null;
        }

        $timezone = config('app.timezone', 'Europe/Riga');
        $today = CarbonImmutable::today($timezone);
        $year = $today->year;

        if ($target < $today->format('m-d')) {
            $year++;
        }

        while (! checkdate($month, $day, $year)) {
            $year++;
        }

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, $timezone)->toDateString();
    }
}

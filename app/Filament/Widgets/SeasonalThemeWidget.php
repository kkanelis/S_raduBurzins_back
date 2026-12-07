<?php

namespace App\Filament\Widgets;

use App\Models\SeasonalTheme;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class SeasonalThemeWidget extends Widget
{
    protected static string $view = 'filament.widgets.seasonal-theme';

    protected int|string|array $columnSpan = 'full';

    public function setMode(string $mode): void
    {
        abort_unless(in_array($mode, ['off', 'auto', 'on'], true), 422);

        $theme = SeasonalTheme::query()->where('key', 'christmas')->firstOrFail();
        abort_unless(config("seasons.{$theme->key}.implemented", false), 403);

        DB::transaction(function () use ($mode, $theme): void {
            if ($mode === 'on') {
                SeasonalTheme::query()
                    ->where('mode', 'on')
                    ->where('id', '<>', $theme->getKey())
                    ->update([
                        'mode' => 'off',
                        'updated_by' => auth()->id(),
                        'updated_at' => now(),
                    ]);
            }

            $theme->mode = $mode;
            $theme->save();
        });
    }
}

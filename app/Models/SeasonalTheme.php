<?php

namespace App\Models;

use App\Services\SeasonalThemeResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class SeasonalTheme extends Model
{
    protected $fillable = [
        'key',
        'name',
        'mode',
        'auto_start',
        'auto_end',
        'countdown_target',
        'countdown_label',
        'banner_title',
        'banner_text',
        'snow_enabled',
        'priority',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'snow_enabled' => 'boolean',
            'priority' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SeasonalTheme $theme): void {
            if (Auth::check()) {
                $theme->updated_by = Auth::id();
            }
        });

        static::saved(function (): void {
            app(SeasonalThemeResolver::class)->forgetCurrent();
        });

        static::deleted(function (): void {
            app(SeasonalThemeResolver::class)->forgetCurrent();
        });
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isActiveOn(CarbonInterface $date): bool
    {
        if ($this->mode === 'on') {
            return true;
        }

        if ($this->mode !== 'auto' || ! $this->auto_start || ! $this->auto_end) {
            return false;
        }

        $monthDay = CarbonImmutable::instance($date)
            ->setTimezone(config('app.timezone', 'Europe/Riga'))
            ->format('m-d');

        if ($this->auto_start <= $this->auto_end) {
            return $monthDay >= $this->auto_start && $monthDay <= $this->auto_end;
        }

        return $monthDay >= $this->auto_start || $monthDay <= $this->auto_end;
    }
}

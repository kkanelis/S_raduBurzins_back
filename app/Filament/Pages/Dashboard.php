<?php

namespace App\Filament\Pages;

use App\Models\ChristmasLottery;
use App\Models\FamilyPearl;
use App\Models\SpecialDay;
use App\Models\User;
use Filament\Pages\Page;

class Dashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $title = 'Vadības centrs';

    protected static ?string $navigationLabel = 'Pārskats';

    protected static ?int $navigationSort = 0;

    protected static string $view = 'filament.pages.dashboard';

    protected function getViewData(): array
    {
        return [
            'stats' => [
                [
                    'label' => 'Lietotāji',
                    'value' => User::count(),
                    'detail' => 'Visi ģimenes profili',
                    'icon' => 'heroicon-o-users',
                    'tone' => 'violet',
                    'url' => \App\Filament\Resources\UserResource::getUrl('index'),
                ],
                [
                    'label' => 'Jāapstiprina',
                    'value' => User::where('is_approved', false)->count(),
                    'detail' => 'Gaida profila apstiprinājumu',
                    'icon' => 'heroicon-o-user-plus',
                    'tone' => 'amber',
                    'url' => \App\Filament\Resources\UserResource::getUrl('index'),
                ],
                [
                    'label' => 'Ģimenes notikumi',
                    'value' => SpecialDay::count(),
                    'detail' => 'Svarīgās dienas',
                    'icon' => 'heroicon-o-calendar-days',
                    'tone' => 'blue',
                    'url' => \App\Filament\Resources\SpecialDayResource::getUrl('index'),
                ],
                [
                    'label' => 'Ģimenes pērles',
                    'value' => FamilyPearl::count(),
                    'detail' => 'Saglabātie stāsti',
                    'icon' => 'heroicon-o-sparkles',
                    'tone' => 'rose',
                    'url' => \App\Filament\Resources\FamilyPearlResource::getUrl('index'),
                ],
                [
                    'label' => 'Loterijas dalībnieki',
                    'value' => ChristmasLottery::count(),
                    'detail' => 'Ziemassvētku izloze',
                    'icon' => 'heroicon-o-gift',
                    'tone' => 'emerald',
                    'url' => \App\Filament\Resources\ChristmasLotteryResource::getUrl('index'),
                ],
            ],
            'pendingUsers' => User::query()
                ->where('is_approved', false)
                ->latest()
                ->limit(5)
                ->get(),
            'upcomingDays' => SpecialDay::query()
                ->whereDate('date', '>=', today())
                ->orderBy('date')
                ->limit(5)
                ->get(),
            'recentPearls' => FamilyPearl::query()
                ->with('category')
                ->latest()
                ->limit(4)
                ->get(),
        ];
    }
}

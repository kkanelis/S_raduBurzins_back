<x-filament::page>
    <div class="admin-dashboard space-y-7 pb-10">
        <section class="admin-hero relative overflow-hidden rounded-[1.75rem] p-6 text-white shadow-2xl shadow-purple-950/15 sm:p-9">
            <div class="admin-hero-orb admin-hero-orb-one"></div>
            <div class="admin-hero-orb admin-hero-orb-two"></div>

            <div class="relative z-10 flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-bold tracking-wide text-white/90 backdrop-blur">
                        <x-heroicon-o-sparkles class="h-4 w-4" />
                        ĢIMENES ADMINISTRĀCIJA
                    </div>
                    <h1 class="mt-5 text-3xl font-black tracking-tight sm:text-5xl">
                        Sveiks, {{ auth()->user()->first_name ?? 'Admin' }}!
                    </h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-white/75 sm:text-base">
                        Viss par ģimeni vienuviet. Pārskati notikumus, palīdz jaunajiem dalībniekiem un rūpējies par kopīgajiem stāstiem.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a
                        href="{{ \App\Filament\Resources\SpecialDayResource::getUrl('create') }}"
                        class="admin-hero-action"
                    >
                        <x-heroicon-o-calendar-days class="h-4 w-4" />
                        Jauns notikums
                    </a>
                    <a
                        href="{{ \App\Filament\Resources\ChristmasLotteryResource::getUrl('create') }}"
                        class="admin-hero-action admin-hero-action-muted"
                    >
                        <x-heroicon-o-gift class="h-4 w-4" />
                        Sākt izlozi
                    </a>
                </div>
            </div>
        </section>

        @livewire(\App\Filament\Widgets\SeasonalThemeWidget::class)

        <section aria-label="Ģimenes pārskats" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($stats as $stat)
                <a
                    href="{{ $stat['url'] }}"
                    data-tone="{{ $stat['tone'] }}"
                    class="admin-stat-card group flex items-start justify-between gap-3 rounded-2xl border border-white/70 bg-white/75 p-5 shadow-lg shadow-purple-950/5 backdrop-blur-xl transition hover:-translate-y-1 hover:shadow-xl"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-gray-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-black tracking-tight text-gray-950">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">{{ $stat['detail'] }}</p>
                    </div>
                    <span class="admin-stat-icon rounded-xl p-2.5 transition group-hover:scale-105">
                        <x-dynamic-component :component="$stat['icon']" class="h-5 w-5" />
                    </span>
                </a>
            @endforeach
        </section>

        <section class="grid gap-5 xl:grid-cols-2">
            <div class="admin-panel-card">
                <div class="admin-panel-heading">
                    <div class="flex items-center gap-3">
                        <span class="admin-heading-icon admin-heading-icon-amber">
                            <x-heroicon-o-user-plus class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-extrabold tracking-tight text-gray-950">Jaunie ģimenes locekļi</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Pārskati un apstiprini jaunus profilus</p>
                        </div>
                    </div>
                    <a href="{{ \App\Filament\Resources\UserResource::getUrl('index') }}" class="admin-text-link">
                        Visi profili
                        <x-heroicon-o-arrow-right class="h-4 w-4" />
                    </a>
                </div>

                <div class="divide-y divide-purple-950/[0.06]">
                    @forelse ($pendingUsers as $pendingUser)
                        <a
                            href="{{ \App\Filament\Resources\UserResource::getUrl('edit', ['record' => $pendingUser]) }}"
                            class="admin-list-row group"
                        >
                            <span class="admin-avatar">{{ mb_substr($pendingUser->first_name, 0, 1) }}{{ mb_substr($pendingUser->last_name, 0, 1) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold text-gray-900">{{ $pendingUser->full_name }}</span>
                                <span class="mt-0.5 block truncate text-xs text-gray-500">{{ $pendingUser->email }}</span>
                            </span>
                            <span class="admin-status-pill">Jāapstiprina</span>
                            <x-heroicon-o-arrow-right class="h-4 w-4 shrink-0 text-gray-400 transition group-hover:translate-x-1 group-hover:text-primary-700" />
                        </a>
                    @empty
                        <div class="admin-empty-state">
                            <span class="admin-empty-icon"><x-heroicon-o-check class="h-5 w-5" /></span>
                            <div>
                                <p class="font-bold text-gray-800">Viss izskatās labi!</p>
                                <p class="mt-1 text-sm text-gray-500">Nav profilu, kas gaidītu apstiprinājumu.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="admin-panel-card">
                <div class="admin-panel-heading">
                    <div class="flex items-center gap-3">
                        <span class="admin-heading-icon admin-heading-icon-blue">
                            <x-heroicon-o-calendar-days class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-lg font-extrabold tracking-tight text-gray-950">Tuvākie notikumi</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Kas ģimenē gaidāms tālāk</p>
                        </div>
                    </div>
                    <a href="{{ \App\Filament\Resources\SpecialDayResource::getUrl('index') }}" class="admin-text-link">
                        Kalendārs
                        <x-heroicon-o-arrow-right class="h-4 w-4" />
                    </a>
                </div>

                <div class="divide-y divide-purple-950/[0.06]">
                    @forelse ($upcomingDays as $upcomingDay)
                        <a
                            href="{{ \App\Filament\Resources\SpecialDayResource::getUrl('edit', ['record' => $upcomingDay]) }}"
                            class="admin-list-row group"
                        >
                            <span class="admin-date-tile">
                                <span>{{ $upcomingDay->date->format('d') }}</span>
                                <span>{{ $upcomingDay->date->translatedFormat('M') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-bold text-gray-900">{{ $upcomingDay->title }}</span>
                                <span class="mt-0.5 block truncate text-xs text-gray-500">
                                    {{ $upcomingDay->location ?: ($upcomingDay->repeats ? 'Atkārtojas katru gadu' : 'Ģimenes notikums') }}
                                </span>
                            </span>
                            <x-heroicon-o-arrow-right class="h-4 w-4 shrink-0 text-gray-400 transition group-hover:translate-x-1 group-hover:text-primary-700" />
                        </a>
                    @empty
                        <div class="admin-empty-state">
                            <span class="admin-empty-icon"><x-heroicon-o-sun class="h-5 w-5" /></span>
                            <div>
                                <p class="font-bold text-gray-800">Kalendārs ir mierīgs</p>
                                <p class="mt-1 text-sm text-gray-500">Pievieno nākamo ģimenes notikumu.</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="admin-panel-card">
            <div class="admin-panel-heading">
                <div class="flex items-center gap-3">
                    <span class="admin-heading-icon admin-heading-icon-rose">
                        <x-heroicon-o-sparkles class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-gray-950">Jaunākās ģimenes pērles</h2>
                        <p class="mt-0.5 text-sm text-gray-500">Pēdējie kopīgajai kolekcijai pievienotie stāsti</p>
                    </div>
                </div>
                <a href="{{ \App\Filament\Resources\FamilyPearlResource::getUrl('index') }}" class="admin-text-link">
                    Visas pērles
                    <x-heroicon-o-arrow-right class="h-4 w-4" />
                </a>
            </div>

            @if ($recentPearls->isNotEmpty())
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($recentPearls as $pearl)
                        <a
                            href="{{ \App\Filament\Resources\FamilyPearlResource::getUrl('edit', ['record' => $pearl]) }}"
                            class="admin-pearl-card group"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate text-xs font-bold uppercase tracking-wide text-primary-700">{{ $pearl->category?->name ?? 'Ģimenes stāsts' }}</span>
                                <span @class([
                                    'admin-pearl-status',
                                    'admin-pearl-status-published' => $pearl->status === 'published',
                                    'admin-pearl-status-pending' => $pearl->status === 'pending',
                                    'admin-pearl-status-rejected' => $pearl->status === 'rejected',
                                ])>
                                    {{ match ($pearl->status) {
                                        'published' => 'Publicēta',
                                        'pending' => 'Gaida',
                                        'rejected' => 'Noraidīta',
                                        default => $pearl->status,
                                    } }}
                                </span>
                            </div>
                            <h3 class="mt-3 line-clamp-2 font-extrabold leading-snug text-gray-900">{{ $pearl->title }}</h3>
                            <p class="mt-2 text-xs text-gray-500">{{ $pearl->created_at->format('d.m.Y') }}</p>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="admin-empty-state">
                    <span class="admin-empty-icon"><x-heroicon-o-book-open class="h-5 w-5" /></span>
                    <div>
                        <p class="font-bold text-gray-800">Stāsti vēl tikai top</p>
                        <p class="mt-1 text-sm text-gray-500">Kad ģimene pievienos pērles, tās būs redzamas šeit.</p>
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-filament::page>

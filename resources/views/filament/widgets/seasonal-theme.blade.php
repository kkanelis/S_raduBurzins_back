@php($activeTheme = app(\App\Services\SeasonalThemeResolver::class)->current())
<x-filament::section>
    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-950">Svētku dizains</h2>
            <p class="mt-1 text-sm text-gray-600">
                {{ $activeTheme?->name ?? 'Nav aktīva svētku dizaina' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-filament::button wire:click="setMode('on')" color="success" icon="heroicon-o-check-circle">
                Ieslēgt visiem
            </x-filament::button>
            <x-filament::button wire:click="setMode('auto')" color="warning" icon="heroicon-o-clock">
                Automātiski
            </x-filament::button>
            <x-filament::button wire:click="setMode('off')" color="gray" icon="heroicon-o-no-symbol">
                Izslēgt
            </x-filament::button>
        </div>
    </div>
</x-filament::section>

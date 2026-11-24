<x-filament::page>
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Push paziņojums ģimenei
            </x-slot>

            <x-slot name="description">
                Nosūti ziņojumu lietotājam vai visiem apstiprinātajiem lietotājiem,
                kuriem ir reģistrēta ierīce. Pārlūka paziņojumu atļaujai jābūt ieslēgtai.
            </x-slot>

            <form wire:submit="send" class="space-y-6">
                {{ $this->form }}

                <x-filament::button
                    type="submit"
                    icon="heroicon-o-paper-airplane"
                    wire:loading.attr="disabled"
                    wire:target="send"
                >
                    <span wire:loading.remove wire:target="send">Nosūtīt paziņojumu</span>
                    <span wire:loading wire:target="send">Nosūta...</span>
                </x-filament::button>
            </form>
        </x-filament::section>
    </div>
</x-filament::page>

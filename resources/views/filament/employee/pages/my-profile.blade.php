<x-filament-panels::page>
    <x-filament::section heading="Your profile" description="Update your contact details, photo, and emergency contact. These apply immediately.">
        {{ $this->form }}

        <x-slot name="footerEnd">
            <x-filament::button wire:click="save">
                Save profile
            </x-filament::button>
        </x-slot>
    </x-filament::section>
</x-filament-panels::page>

<x-filament-panels::page>
    <form wire:submit.prevent="submit">
        {{ $this->form }}

        <div class="mt-6 flex justify-end">
            <x-filament::button type="submit" size="xl" color="success" class="w-full md:w-auto">
                SIMPAN TRANSAKSI 
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>


<form wire:submit="save">
    <x-filament::section>
        {{ $this->form }}

        @error('data.input')
            <p role="alert">{{ $message }}</p>
        @enderror

        <x-slot name="footer">
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">
                Simpan Password
            </x-filament::button>
        </x-slot>
    </x-filament::section>
</form>

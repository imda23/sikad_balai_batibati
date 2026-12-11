<x-filament-panels::page>
    {{ $this->table }}

    <div
        x-data
        wire:ignore
        x-on:kader-password-issued.window="
            $refs.username.textContent = $event.detail.username;
            $refs.password.textContent = $event.detail.password;
            if (!$refs.dialog.open) $refs.dialog.showModal();
        "
    >
        <dialog
            x-ref="dialog"
            aria-labelledby="temporary-password-title"
            class="fi-modal-window" style="margin: auto; width: min(32rem, calc(100% - 2rem)); padding: 1.5rem;"
            x-on:close="$refs.password.textContent = ''"
            x-on:pagehide.window="$refs.password.textContent = ''; $refs.dialog.close()"
            x-on:livewire:navigating.document="$refs.password.textContent = ''; $refs.dialog.close()"
        >
            <h2 id="temporary-password-title" class="text-xl font-semibold">Password sementara</h2>
            <p>Username <strong x-ref="username"></strong></p>
            <p class="mt-2">Salin password ini sebelum menutup dialog. Setelah ditutup, password hanya dapat diatur ulang oleh pengelola akun.</p>
            <p style="margin-block: 1rem; overflow-wrap: anywhere; font-family: monospace;" x-ref="password"></p>
            <form method="dialog">
                <x-filament::button type="submit" autofocus>Tutup</x-filament::button>
            </form>
        </dialog>
    </div>
</x-filament-panels::page>

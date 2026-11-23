<div
    x-data="{ rememberUsername: false }"
    data-username-storage-key="sikad.login.username.{{ filament()->getCurrentPanel()->getId() }}"
    x-init="$nextTick(() => {
        try {
            const saved = localStorage.getItem($el.dataset.usernameStorageKey)
            if (!saved) return

            rememberUsername = true
            const username = $el.closest('form')?.querySelector('[autocomplete=username]')
            if (username && !username.value) {
                username.value = saved
                username.dispatchEvent(new Event('input', { bubbles: true }))
            }
        } catch {
            // Login remains available when browser storage is disabled.
        }
    })"
    x-on:submit.window.capture="
        if ($event.target === $el.closest('form') && rememberUsername) {
            try {
                const username = $event.target.querySelector('[autocomplete=username]')?.value.trim()
                if (username) localStorage.setItem($el.dataset.usernameStorageKey, username)
            } catch {}
        }
    "
>
    <label class="sikad-remember-username">
        <x-filament::input.checkbox x-model="rememberUsername"
            x-on:change="
                if (!$event.target.checked) {
                    try { localStorage.removeItem($el.closest('[data-username-storage-key]').dataset.usernameStorageKey) } catch {}
                }
            "
        />
        <span>Ingatkan saya <span class="sikad-remember-description">· Username saja di perangkat ini</span></span>
    </label>

    @error('data.login')
        <p class="sikad-login-error" role="alert">{{ $message }}</p>
    @enderror

    <p wire:loading wire:target="authenticate" role="status">Sedang masuk…</p>
</div>

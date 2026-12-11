{{--
    Globaler Bestätigungs-Dialog — ersetzt die nativen Browser-confirm()
    (wire:confirm / JS confirm). Design wie Tag-/Signatur-Modal: weisser
    Karten-Dialog, Backdrop ohne Blur.

    Einmal pro Top-Level-Livewire-View einbinden (detail/manage/settings).
    Verschachtelte Sub-Components teilen sich diese eine Instanz.

    Nutzung an Buttons/Links (statt wire:click + wire:confirm):
        <button x-on:click="await $locationsConfirm(`Wirklich löschen?`) && $wire.deleteX('{{ $uuid }}')">…</button>
        <button x-on:click.stop="await $locationsConfirm(`Position löschen?`) && $wire.deletePosition({{ $id }})">…</button>

    $locationsConfirm(message, title?) liefert ein Promise<boolean> (true = OK).
--}}
<div x-data="locationsConfirmModal()"
     x-show="open"
     x-cloak
     style="display: none"
     @keydown.window.escape="cancel()"
     class="fixed inset-0 z-[120] flex items-center justify-center p-4"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">

    <div class="absolute inset-0 bg-[rgba(15,23,42,0.6)]" @click="cancel()"></div>

    <div class="relative z-[120] w-full max-w-md bg-[color:var(--nx-surface)] rounded-[10px] shadow-[var(--nx-shadow-pop)] p-5"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">
        <h3 class="text-base font-bold text-[color:var(--nx-text)] m-0 mb-2" x-text="title"></h3>
        <p class="text-[0.8rem] text-[color:var(--nx-muted)] leading-relaxed m-0 whitespace-pre-line" x-text="message"></p>
        <div class="flex justify-end gap-2 mt-5">
            <button type="button" @click="cancel()"
                    class="px-3.5 py-2 rounded-md border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] text-[color:var(--nx-muted)] text-xs font-medium hover:bg-[color:var(--nx-hover)]">Abbrechen</button>
            <button type="button" x-ref="okBtn" @click="confirmIt()"
                    class="px-4 py-2 rounded-md bg-[color:var(--nx-accent)] hover:opacity-90 text-[color:var(--nx-on-accent)] text-xs font-semibold border-0">OK</button>
        </div>
    </div>
</div>

@assets
<script>
    // Registrierung robust gegen wire:navigate: kommt man aus einem anderen
    // Modul, ist Alpine laengst initialisiert und 'alpine:init' feuert nicht
    // mehr. Ohne Registrierung bliebe x-data unaufgeloest und der Dialog
    // stuende leer offen. Deshalb sofort registrieren, falls Alpine schon da ist.
    function _registerLocationsConfirmWithAlpine() {
        if (!window.Alpine || typeof window.Alpine.data !== 'function') return false;
        if (window.Alpine.__locationsConfirmRegistered) return true;
        window.Alpine.__locationsConfirmRegistered = true;

        // Alpine-Magic: await $locationsConfirm(`Nachricht`) -> Promise<boolean>
        window.Alpine.magic('locationsConfirm', () => (message, title) => new Promise((resolve) => {
            window.dispatchEvent(new CustomEvent('locations-confirm-open', {
                detail: { message: message ?? '', title: title ?? 'Bestätigung', resolve },
            }));
        }));

        window.Alpine.data('locationsConfirmModal', () => ({
            open: false,
            title: 'Bestätigung',
            message: '',
            _resolve: null,
            _onOpen: null,
            init() {
                this._onOpen = (e) => {
                    // Falls ein vorheriger Dialog noch offen ist: abbrechen.
                    if (this._resolve) { this._resolve(false); }
                    this.message = e.detail.message;
                    this.title = e.detail.title;
                    this._resolve = e.detail.resolve;
                    this.open = true;
                    this.$nextTick(() => this.$refs.okBtn?.focus());
                };
                window.addEventListener('locations-confirm-open', this._onOpen);
            },
            destroy() {
                // Beim Seitenwechsel (wire:navigate) keinen Listener zuruecklassen.
                window.removeEventListener('locations-confirm-open', this._onOpen);
            },
            confirmIt() {
                this.open = false;
                const r = this._resolve; this._resolve = null;
                if (r) r(true);
            },
            cancel() {
                this.open = false;
                const r = this._resolve; this._resolve = null;
                if (r) r(false);
            },
        }));

        return true;
    }
    if (!_registerLocationsConfirmWithAlpine()) {
        document.addEventListener('alpine:init', _registerLocationsConfirmWithAlpine);
        document.addEventListener('alpine:initialized', _registerLocationsConfirmWithAlpine);
    }
</script>
@endassets

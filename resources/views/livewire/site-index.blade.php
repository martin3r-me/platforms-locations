@php
    // Dialogfelder wie im Anlegen-Dialog des Events-Moduls.
    $mLabel = 'text-xs font-semibold text-[color:var(--nx-muted)] block mb-1';
    $mIn    = 'w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm text-[color:var(--nx-text)] focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]';
    $mErr   = 'mt-1 text-xs text-[color:var(--nx-danger)]';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Sites" icon="heroicon-o-building-library" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Locations', 'href' => route('locations.dashboard'), 'icon' => 'map-pin'],
            ['label' => 'Sites'],
        ]">
            <x-nx-button variant="primary" wire:click="openCreate">
                <span class="flex items-center gap-2">
                    @svg('heroicon-o-plus', 'w-4 h-4')
                    Neuer Site
                </span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container>
        @include('locations::partials.confirm-modal')

        <div class="space-y-6">
            @if(session('locations_error'))
                <div class="px-4 py-2.5 rounded-md bg-[rgba(224,49,49,.12)] border border-[rgba(224,49,49,.3)] text-sm text-[color:var(--nx-danger)] flex items-center gap-2">
                    @svg('heroicon-o-exclamation-triangle', 'w-4 h-4 shrink-0')
                    {{ session('locations_error') }}
                </div>
            @endif

            <x-locations::kachel title="Sites"
                :subtitle="$sites->count() . ' ' . ($sites->count() === 1 ? 'Standort' : 'Standorte') . ' – Eltern-Container für Locations'">
                @if($sites->isEmpty())
                    <x-nx-empty icon="heroicon-o-building-library">
                        Noch keine Sites angelegt – Sites gruppieren Locations nach Standort.
                        <x-slot name="action">
                            <x-nx-button variant="primary" wire:click="openCreate">
                                <span class="flex items-center gap-2">
                                    @svg('heroicon-o-plus', 'w-4 h-4')
                                    Neuer Site
                                </span>
                            </x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                @else
                    <x-nx-table>
                        <x-nx-table-header>
                            <x-nx-table-header-cell>Name</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Ort</x-nx-table-header-cell>
                            <x-nx-table-header-cell align="right">Locations</x-nx-table-header-cell>
                            <x-nx-table-header-cell class="w-20"></x-nx-table-header-cell>
                        </x-nx-table-header>
                        <x-nx-table-body>
                            @foreach($sites as $site)
                                <x-nx-table-row class="group" wire:key="site-{{ $site->uuid }}">
                                    <x-nx-table-cell>
                                        <a href="{{ route('locations.sites.show', $site->uuid) }}" wire:navigate
                                           class="text-xs font-semibold text-[color:var(--nx-text)] no-underline hover:underline">{{ $site->name }}</a>
                                        @if($site->description)
                                            <p class="m-0 mt-0.5 line-clamp-1 text-xs text-[color:var(--nx-faint)]">{{ $site->description }}</p>
                                        @endif
                                    </x-nx-table-cell>
                                    <x-nx-table-cell>
                                        <span class="text-xs text-[color:var(--nx-muted)]">{{ $site->full_address ?: '—' }}</span>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell align="right">
                                        <span class="text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $site->locations_count }}</span>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell align="right">
                                        {{-- Sekundaeraktionen ruhig bis zum Hovern; auf Touch-Geraeten immer sichtbar --}}
                                        <div class="flex items-center justify-end gap-1 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100 [@media(hover:none)]:opacity-100">
                                            <x-nx-button variant="ghost" icon :href="route('locations.sites.show', $site->uuid)" wire:navigate title="Bearbeiten">
                                                @svg('heroicon-o-pencil-square', 'w-4 h-4')
                                            </x-nx-button>
                                            <x-nx-button variant="ghost" icon type="button" title="Löschen"
                                                class="hover:text-[color:var(--nx-danger)]"
                                                x-on:click.stop="await $locationsConfirm({{ \Illuminate\Support\Js::from('Site „' . $site->name . '“ wirklich löschen?') }}, 'Site löschen') && $wire.delete({{ \Illuminate\Support\Js::from($site->uuid) }})">
                                                @svg('heroicon-o-trash', 'w-4 h-4')
                                            </x-nx-button>
                                        </div>
                                    </x-nx-table-cell>
                                </x-nx-table-row>
                            @endforeach
                        </x-nx-table-body>
                    </x-nx-table>
                @endif
            </x-locations::kachel>
        </div>

        {{-- ===== Dialog: neuer Site ===== --}}
        <x-nx-modal wire:model="showModal" size="md" :hideFooter="true">
            <x-slot name="header">Neuer Site</x-slot>

            <form wire:submit.prevent="save" class="space-y-4">
                <div>
                    <label class="{{ $mLabel }}">Name *</label>
                    <input wire:model="name" type="text" placeholder="z.B. Messegelände Köln" class="{{ $mIn }}">
                    @error('name') <p class="{{ $mErr }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="{{ $mLabel }}">Beschreibung</label>
                    <textarea wire:model="description" rows="2" placeholder="Optionale Beschreibung" class="{{ $mIn }}"></textarea>
                </div>

                <div class="grid grid-cols-[1fr_80px] gap-3">
                    <div>
                        <label class="{{ $mLabel }}">Straße</label>
                        <input wire:model="street" type="text" placeholder="z.B. Messeplatz" class="{{ $mIn }}">
                    </div>
                    <div>
                        <label class="{{ $mLabel }}">Nr.</label>
                        <input wire:model="street_number" type="text" placeholder="1" class="{{ $mIn }}">
                    </div>
                </div>

                <div class="grid grid-cols-[100px_1fr] gap-3">
                    <div>
                        <label class="{{ $mLabel }}">PLZ</label>
                        <input wire:model="postal_code" type="text" placeholder="50679" class="{{ $mIn }}">
                    </div>
                    <div>
                        <label class="{{ $mLabel }}">Ort</label>
                        <input wire:model="city" type="text" placeholder="Köln" class="{{ $mIn }}">
                    </div>
                </div>

                <div>
                    <label class="{{ $mLabel }}">Land</label>
                    <input wire:model="country" type="text" placeholder="Deutschland" class="{{ $mIn }}">
                </div>

                <p class="m-0 border-t border-[color:var(--nx-line)] pt-3 text-xs text-[color:var(--nx-muted)]">
                    Weitere Details (GPS, Kontakt, Notizen) können nach dem Anlegen auf der Detail-Seite gepflegt werden.
                </p>

                <div class="flex justify-end gap-2 border-t border-[color:var(--nx-line)] pt-4">
                    <x-nx-button type="button" wire:click="closeModal">Abbrechen</x-nx-button>
                    <x-nx-button type="submit" variant="primary">
                        <span wire:loading.remove wire:target="save">Site anlegen</span>
                        <span wire:loading wire:target="save">Speichern …</span>
                    </x-nx-button>
                </div>
            </form>
        </x-nx-modal>
    </x-ui-page-container>
</x-ui-page>

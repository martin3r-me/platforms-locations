@php
    // Dialogfelder wie im Anlegen-Dialog des Events-Moduls.
    $mLabel = 'text-xs font-semibold text-[color:var(--nx-muted)] block mb-1';
    $mIn    = 'w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] px-3 py-2 text-sm text-[color:var(--nx-text)] focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]';
    $mErr   = 'mt-1 text-xs text-[color:var(--nx-danger)]';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Locations" icon="heroicon-o-building-office" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Locations', 'href' => route('locations.dashboard'), 'icon' => 'map-pin'],
            ['label' => 'Alle Locations'],
        ]">
            <x-nx-button variant="primary" wire:click="openCreate">
                <span class="flex items-center gap-2">
                    @svg('heroicon-o-plus', 'w-4 h-4')
                    Neue Location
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

            {{-- Kennzahlen wie ueber der Veranstaltungsliste --}}
            <x-nx-stat-grid cols="3">
                <x-nx-stat label="Locations" :value="(string) $locations->count()" hint="insgesamt"
                    icon="heroicon-o-map-pin" accent="var(--nx-accent)" />
                <x-nx-stat label="Sites" :value="(string) $locations->pluck('site_id')->filter()->unique()->count()" hint="Standorte"
                    icon="heroicon-o-building-library" accent="var(--nx-info)" />
                <x-nx-stat label="Kapazität" :value="number_format((int) $locations->sum('pax_max'), 0, ',', '.')" hint="PAX gesamt"
                    icon="heroicon-o-users" accent="var(--nx-success)" />
            </x-nx-stat-grid>

            <x-locations::kachel title="Stammdaten"
                :subtitle="$locations->count() . ' ' . ($locations->count() === 1 ? 'Location' : 'Locations')">
                @if($locations->isEmpty())
                    <x-nx-empty icon="heroicon-o-building-office">
                        Noch keine Locations angelegt
                        <x-slot name="action">
                            <x-nx-button variant="primary" wire:click="openCreate">
                                <span class="flex items-center gap-2">
                                    @svg('heroicon-o-plus', 'w-4 h-4')
                                    Neue Location
                                </span>
                            </x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                @else
                    <x-nx-table>
                        <x-nx-table-header>
                            <x-nx-table-header-cell>Name</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Kürzel</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Site</x-nx-table-header-cell>
                            <x-nx-table-header-cell align="right">PAX Min</x-nx-table-header-cell>
                            <x-nx-table-header-cell align="right">PAX Max</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Mehrfach</x-nx-table-header-cell>
                            <x-nx-table-header-cell>Adresse</x-nx-table-header-cell>
                            <x-nx-table-header-cell class="w-20"></x-nx-table-header-cell>
                        </x-nx-table-header>
                        <x-nx-table-body>
                            @foreach($locations as $location)
                                <x-nx-table-row class="group" wire:key="loc-{{ $location->uuid }}">
                                    <x-nx-table-cell>
                                        <a href="{{ route('locations.show', $location->uuid) }}" wire:navigate
                                           class="text-xs font-semibold text-[color:var(--nx-text)] no-underline hover:underline">{{ $location->name }}</a>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell>
                                        <span class="rounded bg-[color:var(--nx-bg)] px-1.5 py-0.5 font-mono text-xs font-bold uppercase text-[color:var(--nx-muted)]">{{ $location->kuerzel }}</span>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell>
                                        <span class="text-xs text-[color:var(--nx-muted)]">{{ $location->site?->name ?: '—' }}</span>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell align="right">
                                        <span class="text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $location->pax_min ?: '—' }}</span>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell align="right">
                                        <span class="text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $location->pax_max ?: '—' }}</span>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell>
                                        @if($location->mehrfachbelegung)
                                            <x-nx-badge variant="success">Ja</x-nx-badge>
                                        @else
                                            <span class="text-xs text-[color:var(--nx-faint)]">Nein</span>
                                        @endif
                                    </x-nx-table-cell>
                                    <x-nx-table-cell>
                                        <div class="flex max-w-xs items-center gap-1.5">
                                            @if($location->hasCoordinates())
                                                <span class="shrink-0 text-[color:var(--nx-muted)]" title="Position hinterlegt ({{ number_format($location->latitude, 4) }}, {{ number_format($location->longitude, 4) }})">
                                                    @svg('heroicon-o-map-pin', 'w-3.5 h-3.5')
                                                </span>
                                            @endif
                                            <span class="line-clamp-1 text-xs text-[color:var(--nx-muted)]">{{ $location->adresse ?: '—' }}</span>
                                        </div>
                                    </x-nx-table-cell>
                                    <x-nx-table-cell align="right">
                                        {{-- Sekundaeraktionen ruhig bis zum Hovern; auf Touch-Geraeten immer sichtbar --}}
                                        <div class="flex items-center justify-end gap-1 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100 [@media(hover:none)]:opacity-100">
                                            <x-nx-button variant="ghost" icon :href="route('locations.show', $location->uuid)" wire:navigate title="Bearbeiten">
                                                @svg('heroicon-o-pencil-square', 'w-4 h-4')
                                            </x-nx-button>
                                            <x-nx-button variant="ghost" icon type="button" title="Löschen"
                                                class="hover:text-[color:var(--nx-danger)]"
                                                x-on:click.stop="await $locationsConfirm({{ \Illuminate\Support\Js::from('Location „' . $location->name . '“ wirklich löschen?') }}, 'Location löschen') && $wire.delete({{ \Illuminate\Support\Js::from($location->uuid) }})">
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

        {{-- ===== Dialog: neue Location ===== --}}
        <x-nx-modal wire:model="showModal" size="md" :hideFooter="true">
            <x-slot name="header">Neue Location</x-slot>

            <form wire:submit.prevent="save" class="space-y-4">
                <div class="grid grid-cols-[1fr_140px] gap-3">
                    <div>
                        <label class="{{ $mLabel }}">Name *</label>
                        <input wire:model="name" type="text" placeholder="z.B. Großer Saal" class="{{ $mIn }}">
                        @error('name') <p class="{{ $mErr }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $mLabel }}">Kürzel *</label>
                        <input wire:model="kuerzel" type="text" placeholder="z.B. GOH" maxlength="20" class="{{ $mIn }} font-mono uppercase">
                        @error('kuerzel') <p class="{{ $mErr }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $mLabel }}">PAX Min</label>
                        <input wire:model="pax_min" type="number" min="0" placeholder="0" class="{{ $mIn }} font-mono">
                        @error('pax_min') <p class="{{ $mErr }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $mLabel }}">PAX Max (inkl. Personal)</label>
                        <input wire:model="pax_max" type="number" min="0" placeholder="0" class="{{ $mIn }} font-mono">
                        @error('pax_max') <p class="{{ $mErr }}">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="{{ $mLabel }}">Adresse</label>
                    <div class="relative">
                        <input wire:model.live.debounce.400ms="adresse" type="text" placeholder="Straße Nr., PLZ Ort"
                               autocomplete="off" class="{{ $mIn }}" />
                        <div wire:loading wire:target="adresse,searchAddress"
                             class="absolute right-3 top-1/2 -translate-y-1/2 text-[color:var(--nx-muted)]">
                            @svg('heroicon-o-arrow-path', 'w-4 h-4 animate-spin')
                        </div>

                        @if(!empty($addressSuggestions))
                            <ul class="absolute left-0 right-0 top-full z-20 m-0 mt-1 max-h-60 list-none overflow-y-auto rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] p-0 py-1 shadow-[var(--nx-shadow-pop)]">
                                @foreach($addressSuggestions as $i => $s)
                                    <li>
                                        <button type="button" wire:click.prevent="selectSuggestion({{ $i }})"
                                                class="flex w-full items-start gap-2 px-3 py-1.5 text-left text-xs text-[color:var(--nx-text)] transition-colors hover:bg-[color:var(--nx-hover)]">
                                            @svg('heroicon-o-map-pin', 'w-3.5 h-3.5 text-[color:var(--nx-faint)] shrink-0 mt-0.5')
                                            <span class="line-clamp-2">{{ $s['display'] }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="flex cursor-pointer select-none items-center gap-2">
                        <input wire:model="mehrfachbelegung" type="checkbox" class="h-4 w-4 cursor-pointer rounded-[4px] accent-[var(--nx-accent)]">
                        <span class="text-sm text-[color:var(--nx-text)]">Mehrfachbelegung erlaubt</span>
                    </label>
                    <p class="ml-6 mt-1 text-xs text-[color:var(--nx-muted)]">Raum kann an einem Tag mehrfach gebucht werden</p>
                </div>

                <p class="m-0 border-t border-[color:var(--nx-line)] pt-3 text-xs text-[color:var(--nx-muted)]">
                    Weitere Details (Beschreibung, Bestuhlung, Preise, Assets) können nach dem Anlegen auf der Detail-Seite gepflegt werden.
                </p>

                <div class="flex justify-end gap-2 border-t border-[color:var(--nx-line)] pt-4">
                    <x-nx-button type="button" wire:click="closeModal">Abbrechen</x-nx-button>
                    <x-nx-button type="submit" variant="primary">
                        <span wire:loading.remove wire:target="save">Location anlegen</span>
                        <span wire:loading wire:target="save">Speichern …</span>
                    </x-nx-button>
                </div>
            </form>
        </x-nx-modal>
    </x-ui-page-container>
</x-ui-page>

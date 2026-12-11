@php
    // Feldgeometrie wie im Basis-Tab des Events-Moduls (x-nx-input-* size="sm"):
    // normale Formularfelder in 12px, keine dichten Tabellenzellen.
    $nxIn   = 'w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-xs text-[color:var(--nx-text)] transition-colors focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)] focus:border-[color:var(--nx-accent)]';
    $nxInMn = $nxIn . ' font-mono';
    $nxErr  = 'm-0 mt-1 text-xs text-[color:var(--nx-danger)]';
    $nxHint = 'm-0 mt-1 text-xs text-[color:var(--nx-muted)]';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$site->name" icon="heroicon-o-building-library" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Locations', 'href' => route('locations.dashboard'), 'icon' => 'map-pin'],
            ['label' => 'Sites', 'href' => route('locations.sites')],
            ['label' => $site->name],
        ]">
            <div class="flex items-center gap-2">
                <x-nx-button variant="ghost" icon type="button" title="Site löschen"
                    class="hover:text-[color:var(--nx-danger)]"
                    x-on:click="await $locationsConfirm({{ \Illuminate\Support\Js::from('Site „' . $site->name . '“ wirklich löschen?') }}, 'Site löschen') && $wire.delete()">
                    @svg('heroicon-o-trash', 'w-4 h-4')
                </x-nx-button>
                <x-nx-button variant="primary" wire:click="save">
                    <span wire:loading.remove wire:target="save" class="flex items-center gap-2">
                        @svg('heroicon-o-check', 'w-4 h-4')
                        Speichern
                    </span>
                    <span wire:loading wire:target="save">Speichern …</span>
                </x-nx-button>
            </div>
        </x-ui-page-actionbar>
    </x-slot>

    {{-- Navigation zwischen den Sites - dieselbe Form wie die Navigation in der Veranstaltung --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Sites" width="w-72" :defaultOpen="true" side="left">
            <nav class="p-3 space-y-0.5 text-xs">
                @foreach($allSites as $s)
                    <a href="{{ route('locations.sites.show', $s->uuid) }}" wire:navigate
                       class="flex items-center gap-2 px-3 py-2 rounded-md transition no-underline
                           {{ $currentUuid === $s->uuid
                               ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold'
                               : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                        @svg('heroicon-o-building-library', 'w-4 h-4 flex-shrink-0')
                        <span class="truncate">{{ $s->name }}</span>
                    </a>
                @endforeach
            </nav>
        </x-ui-page-sidebar>
    </x-slot>

    <x-slot name="activity">
        <x-ui-page-sidebar title="Aktivitäten" width="w-80" :defaultOpen="false" storeKey="activityOpen" side="right">
            @if(empty($activityItems))
                <x-nx-empty icon="heroicon-o-bolt">Keine Aktivitäten</x-nx-empty>
            @else
                <div class="p-3 space-y-3">
                    @foreach($activityItems as $act)
                        <div class="flex items-start gap-2 text-xs">
                            <div class="mt-0.5 flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-[color:var(--nx-bg)] border border-[color:var(--nx-line)]">
                                @svg('heroicon-o-user', 'w-3 h-3 text-[color:var(--nx-muted)]')
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-semibold text-[color:var(--nx-text)]">{{ $act['user_name'] }}</span>
                                    <span class="text-[color:var(--nx-faint)]">{{ $act['created_at'] }}</span>
                                </div>
                                @if($act['message'])
                                    <p class="m-0 mt-0.5 text-[color:var(--nx-text)]">{{ $act['message'] }}</p>
                                @else
                                    <p class="m-0 mt-0.5 text-[color:var(--nx-muted)]">
                                        @switch($act['name'])
                                            @case('created') Site erstellt @break
                                            @case('updated') Site aktualisiert @break
                                            @case('deleted') Site gelöscht @break
                                            @default {{ $act['name'] }}
                                        @endswitch
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui-page-sidebar>
    </x-slot>

    <x-ui-page-container>
        @include('locations::partials.confirm-modal')

        {{-- Alle Abschnitte untereinander, jeder als Kachel - derselbe Aufbau wie
             der Basis-Tab einer Veranstaltung. --}}
        <form wire:submit.prevent="save" class="space-y-4 max-w-[960px] pb-10">

            {{-- Stammdaten --}}
            <x-locations::kachel title="Stammdaten" subtitle="Name und Beschreibung des Standorts">
                <div class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-building-library" label="Name *">
                        <input wire:model="name" type="text" placeholder="z.B. Messegelände Köln" class="{{ $nxIn }} font-medium">
                        @error('name') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-bars-3-bottom-left" label="Beschreibung" class="!items-start">
                        <textarea wire:model="description" rows="3" placeholder="Optionale Beschreibung des Standorts" class="{{ $nxIn }}"></textarea>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-globe-europe-africa" label="International">
                        <label class="inline-flex cursor-pointer select-none items-center gap-2 text-xs text-[color:var(--nx-text)]">
                            <input wire:model="is_international" type="checkbox" class="h-4 w-4 cursor-pointer rounded-[4px] accent-[var(--nx-accent)]">
                            <span>Internationaler Standort</span>
                        </label>
                    </x-nx-property-row>
                </div>
            </x-locations::kachel>

            {{-- Adresse --}}
            <x-locations::kachel title="Adresse" subtitle="Standort-Adresse und GPS-Koordinaten">
                <div class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-map-pin" label="Straße / Nr.">
                        <div class="grid grid-cols-[1fr_80px] gap-2">
                            <input wire:model.live.debounce.500ms="street" type="text" placeholder="z.B. Messeplatz" class="{{ $nxIn }}">
                            <input wire:model="street_number" type="text" placeholder="1" class="{{ $nxIn }}">
                        </div>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-map" label="PLZ / Ort">
                        <div class="grid grid-cols-[100px_1fr] gap-2">
                            <input wire:model="postal_code" type="text" placeholder="50679" class="{{ $nxIn }}">
                            <input wire:model.live.debounce.500ms="city" type="text" placeholder="Köln" class="{{ $nxIn }}">
                        </div>
                    </x-nx-property-row>

                    @if(!empty($addressSuggestions))
                        <div class="px-2 py-1.5">
                            <ul class="m-0 max-h-60 list-none overflow-y-auto rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] p-0 py-1 shadow-[var(--nx-shadow-pop)]">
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
                        </div>
                    @endif

                    <x-nx-property-row icon="heroicon-o-flag" label="Bundesland / Land">
                        <div class="grid grid-cols-2 gap-2">
                            <input wire:model="state" type="text" placeholder="NRW" class="{{ $nxIn }}">
                            <input wire:model="country" type="text" placeholder="Deutschland" class="{{ $nxIn }}">
                        </div>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-clock" label="Ländercode / Zeitzone">
                        <div class="grid grid-cols-[80px_1fr] gap-2">
                            <input wire:model="country_code" type="text" maxlength="2" placeholder="DE" class="{{ $nxInMn }} uppercase">
                            <input wire:model="timezone" type="text" placeholder="Europe/Berlin" class="{{ $nxIn }}">
                        </div>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-globe-alt" label="GPS-Koordinaten">
                        <div class="flex items-center justify-between gap-2">
                            @if($latitude !== null && $longitude !== null)
                                <span class="font-mono text-xs tabular-nums text-[color:var(--nx-text)]">
                                    {{ number_format($latitude, 6) }}, {{ number_format($longitude, 6) }}
                                </span>
                                <button type="button" wire:click="clearCoordinates"
                                        class="flex items-center gap-1 text-xs text-[color:var(--nx-muted)] transition-colors hover:text-[color:var(--nx-danger)]">
                                    @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                                    Position entfernen
                                </button>
                            @else
                                <span class="text-xs text-[color:var(--nx-faint)]">Tipp: Adresse eingeben, Vorschlag wählen.</span>
                            @endif
                        </div>
                    </x-nx-property-row>
                </div>
            </x-locations::kachel>

            {{-- Kontakt --}}
            <x-locations::kachel title="Kontakt" subtitle="Telefon, E-Mail, Website">
                <div class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-phone" label="Telefon">
                        <input wire:model="phone" type="text" placeholder="+49 221 12345" class="{{ $nxIn }}">
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-envelope" label="E-Mail">
                        <input wire:model="email" type="email" placeholder="info@example.com" class="{{ $nxIn }}">
                        @error('email') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-link" label="Website">
                        <input wire:model="website" type="text" placeholder="https://www.example.com" class="{{ $nxIn }}">
                    </x-nx-property-row>
                </div>
            </x-locations::kachel>

            {{-- Notizen --}}
            <x-locations::kachel title="Notizen" subtitle="Interne Notizen zum Standort">
                <div class="p-2">
                    <textarea wire:model="notes" rows="4" placeholder="Interne Notizen …" class="{{ $nxIn }}"></textarea>
                </div>
            </x-locations::kachel>

            {{-- Site-Bilder fuer das Booklet --}}
            <x-locations::kachel title="Site-Bilder"
                :subtitle="count($siteImages ?? []) . ' ' . (count($siteImages ?? []) === 1 ? 'Bild' : 'Bilder') . ' · erscheinen im Booklet als Einleitung zu jeder zugeordneten Location'">
                <div class="p-2 space-y-3">
                    @if(!empty($siteImages))
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                            @foreach($siteImages as $img)
                                <div class="relative overflow-hidden rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                                    <a href="{{ $img['url'] }}" target="_blank" rel="noopener" class="block bg-[color:var(--nx-bg)]">
                                        <img src="{{ $img['thumbnail'] ?? $img['url'] }}" alt="{{ $img['title'] }}"
                                             class="h-28 w-full object-cover transition-opacity hover:opacity-90">
                                    </a>
                                    <div class="flex items-center gap-1 px-2 py-1 text-xs">
                                        <span class="flex-1 truncate text-[color:var(--nx-muted)]" title="{{ $img['title'] }}">{{ $img['title'] }}</span>
                                        <button type="button" title="Bild entfernen"
                                                x-on:click="await $locationsConfirm('Bild wirklich entfernen?') && $wire.deleteSiteImage({{ (int) $img['id'] }})"
                                                class="rounded p-1 text-[color:var(--nx-faint)] transition-colors hover:bg-[rgba(224,49,49,.08)] hover:text-[color:var(--nx-danger)]">
                                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div x-data="{ over: false }"
                         @dragover.prevent.stop="over = true"
                         @dragleave.prevent.stop="over = false"
                         @drop.prevent.stop="
                             over = false;
                             if (!$event.dataTransfer.files.length) return;
                             const dt = new DataTransfer();
                             for (const f of $event.dataTransfer.files) dt.items.add(f);
                             $refs.input.files = dt.files;
                             $refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                         "
                         @click="$refs.input.click()"
                         :class="over ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)]' : 'border-[color:var(--nx-line-strong)] hover:bg-[color:var(--nx-hover)]'"
                         class="cursor-pointer rounded-[8px] border border-dashed px-3 py-4 text-center transition-colors">
                        <input type="file"
                               multiple
                               wire:model="newSiteImages"
                               x-ref="input"
                               accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                               class="sr-only">
                        <div class="flex items-center justify-center gap-2 text-xs text-[color:var(--nx-muted)]">
                            @svg('heroicon-o-cloud-arrow-up', 'w-4 h-4')
                            <span>Bilder hierher ziehen oder klicken (Mehrfachauswahl)</span>
                        </div>
                        <div wire:loading wire:target="newSiteImages,uploadSiteImages" class="mt-1 flex items-center justify-center gap-1 text-xs text-[color:var(--nx-muted)]">
                            @svg('heroicon-o-arrow-path', 'w-3 h-3 animate-spin')
                            Upload läuft …
                        </div>
                        @error('newSiteImages')
                            <p class="{{ $nxErr }}">{{ $message }}</p>
                        @enderror
                        <p class="m-0 mt-1 text-xs text-[color:var(--nx-faint)]">PNG, JPG oder WEBP, max. 15 MB pro Bild.</p>
                    </div>
                </div>
            </x-locations::kachel>

            {{-- Zugehoerige Locations --}}
            <x-locations::kachel title="Zugehörige Locations"
                :subtitle="$locations->count() . ' ' . ($locations->count() === 1 ? 'Location' : 'Locations') . ' an diesem Standort'">
                @forelse($locations as $loc)
                    <a href="{{ route('locations.show', $loc->uuid) }}" wire:navigate wire:key="site-loc-{{ $loc->uuid }}"
                       class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-2.5 no-underline transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                        <span class="shrink-0 rounded bg-[color:var(--nx-bg)] px-1.5 py-0.5 font-mono text-xs font-bold uppercase text-[color:var(--nx-muted)]">{{ $loc->kuerzel }}</span>
                        <span class="min-w-0 flex-1 truncate text-xs font-medium text-[color:var(--nx-text)]">{{ $loc->name }}</span>
                        @svg('heroicon-o-chevron-right', 'w-4 h-4 shrink-0 text-[color:var(--nx-faint)]')
                    </a>
                @empty
                    <x-nx-empty icon="heroicon-o-building-office">Noch keine Locations diesem Site zugeordnet</x-nx-empty>
                @endforelse
            </x-locations::kachel>

        </form>
    </x-ui-page-container>
</x-ui-page>

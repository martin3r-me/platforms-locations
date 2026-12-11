@php
    // Feldgeometrie wie im Basis-Tab des Events-Moduls (x-nx-input-* size="sm"):
    // normale Formularfelder in 12px.
    $nxIn   = 'w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-xs text-[color:var(--nx-text)] transition-colors focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)] focus:border-[color:var(--nx-accent)]';
    $nxInMn = $nxIn . ' font-mono';
    $nxErr  = 'm-0 mt-1 text-xs text-[color:var(--nx-danger)]';
    $nxHint = 'm-0 mt-1 text-xs text-[color:var(--nx-muted)]';

    // Zeilenfelder wie in Raeume und Ablauf: ruhig bis zum Hovern, die Zeile
    // selbst traegt die Hairline.
    $feld = 'w-full rounded-[6px] border border-transparent bg-transparent px-2 py-1 text-xs text-[color:var(--nx-text)] transition-colors '
          . 'placeholder-[color:var(--nx-faint)] hover:border-[color:var(--nx-line-strong)] focus:border-[color:var(--nx-accent)] focus:bg-white focus:outline-none';
    $feldZahl = $feld . ' text-right tabular-nums';
    // Felder der Hinzufuegen-Zeile: eine Schrift, eine Hoehe.
    $neuFeld = 'h-9 w-full rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 text-xs text-[color:var(--nx-text)] focus:border-[color:var(--nx-accent)] focus:outline-none';

    // Spaltenkopf und Zeile der drei Listen (Bestuhlung, Mietpreise, Add-ons)
    $kopf  = 'grid items-center gap-2 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-1.5 text-xs font-semibold text-[color:var(--nx-muted)]';
    $zeile = 'group grid items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-1.5 transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]';
    $zeileLoeschen = 'rounded-[6px] p-1.5 text-[color:var(--nx-faint)] opacity-0 transition group-hover:opacity-100 focus:opacity-100 hover:bg-[rgba(224,49,49,.08)] hover:text-[color:var(--nx-danger)]';
    $iconKnopf = 'rounded-[6px] p-1.5 text-[color:var(--nx-muted)] transition-colors hover:bg-[color:var(--nx-hover)] hover:text-[color:var(--nx-text)]';
    $chip = 'shrink-0 rounded bg-[color:var(--nx-bg)] px-1.5 py-0.5 font-mono text-xs font-bold uppercase text-[color:var(--nx-muted)]';

    $dropzone = 'cursor-pointer rounded-[8px] border border-dashed p-3 text-center transition-colors';
    $dropzoneAn  = 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent-soft)]';
    $dropzoneAus = 'border-[color:var(--nx-line-strong)] hover:bg-[color:var(--nx-hover)]';

    $einheiten = [
        ['value' => 'pro_tag',    'label' => 'pro Tag'],
        ['value' => 'pro_va_tag', 'label' => 'pro VA-Tag'],
        ['value' => 'einmalig',   'label' => 'einmalig'],
        ['value' => 'pro_stueck', 'label' => 'pro Stück'],
    ];

    // Navigation links: Locations nach Site gruppiert, zuletzt die ohne Site.
    $navGruppen = [];
    $alle = collect($allLocations);
    if ($allSites->isNotEmpty()) {
        foreach ($allSites as $navSite) {
            $locs = $alle->where('site_id', $navSite->id);
            if ($locs->isNotEmpty()) {
                $navGruppen[] = ['label' => $navSite->name, 'locations' => $locs];
            }
        }
        $ohneSite = $alle->filter(fn ($l) => empty($l->site_id));
        if ($ohneSite->isNotEmpty()) {
            $navGruppen[] = ['label' => 'Ohne Site', 'locations' => $ohneSite];
        }
    } else {
        $navGruppen[] = ['label' => null, 'locations' => $alle];
    }
@endphp

<x-ui-page>
    {{-- Leaflet (OpenStreetMap) --}}
    @once
        <link rel="stylesheet"
              href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
              crossorigin="anonymous" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
                crossorigin="anonymous" defer></script>
    @endonce

    <x-slot name="navbar">
        <x-ui-page-navbar :title="$location->name" icon="heroicon-o-building-office" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Locations', 'href' => route('locations.dashboard'), 'icon' => 'map-pin'],
            ['label' => 'Locations', 'href' => route('locations.manage')],
            ['label' => $location->name],
        ]">
            <div class="flex items-center gap-2">
                <x-nx-button variant="ghost" icon type="button" title="Location löschen"
                    class="hover:text-[color:var(--nx-danger)]"
                    x-on:click="await $locationsConfirm({{ \Illuminate\Support\Js::from('Location „' . $location->name . '“ wirklich löschen?') }}, 'Location löschen') && $wire.delete()">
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

    {{-- Navigation zwischen den Locations - dieselbe Form wie die Navigation in der Veranstaltung --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Locations" width="w-72" :defaultOpen="true" side="left">
            <nav class="p-3 space-y-4 text-xs">
                @foreach($navGruppen as $gruppe)
                    <div>
                        @if($gruppe['label'])
                            <div class="text-xs font-medium text-[color:var(--nx-muted)] uppercase tracking-wider px-3 mb-1">{{ $gruppe['label'] }}</div>
                        @endif
                        <div class="space-y-0.5">
                            @foreach($gruppe['locations'] as $loc)
                                <a href="{{ route('locations.show', $loc->uuid) }}" wire:navigate
                                   class="flex items-center gap-2 px-3 py-2 rounded-md transition no-underline
                                       {{ $currentUuid === $loc->uuid
                                           ? 'bg-[color:var(--nx-accent-soft)] text-[color:var(--nx-accent)] font-semibold'
                                           : 'text-[color:var(--nx-text)] hover:bg-[color:var(--nx-hover)]' }}">
                                    <span class="{{ $chip }}">{{ $loc->kuerzel }}</span>
                                    <span class="truncate">{{ $loc->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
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
                                    <span class="text-[color:var(--nx-faint)]" title="{{ $act['created_at_full'] ?? '' }}">{{ $act['created_at'] }}</span>
                                </div>
                                @if(!empty($act['message']))
                                    <p class="m-0 mt-0.5 text-[color:var(--nx-text)]">{{ $act['message'] }}</p>
                                @else
                                    <p class="m-0 mt-0.5 text-[color:var(--nx-muted)]">
                                        @switch($act['name'])
                                            @case('created') Location erstellt @break
                                            @case('updated')
                                                Location aktualisiert
                                                @if(!empty($act['properties']))
                                                    <span class="text-[color:var(--nx-faint)]">
                                                        ({{ implode(', ', array_keys($act['properties'])) }})
                                                    </span>
                                                @endif
                                                @break
                                            @case('deleted') Location gelöscht @break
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

        {{-- Alle Abschnitte untereinander, jeder als Kachel (x-locations::kachel) -
             derselbe Aufbau wie der Basis-Tab einer Veranstaltung. Reihenfolge:
             was und wo, dann Kapazitaeten und Preise, zuletzt Dateien und Booklet. --}}
        <form wire:submit.prevent="save" class="space-y-4 max-w-[960px] pb-10">

            {{-- ===== Stammdaten ===== --}}
            <x-locations::kachel title="Stammdaten" subtitle="Name, Kapazitäten und Grunddaten">
                <div class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-building-office" label="Name *">
                        <input wire:model="name" type="text" placeholder="z.B. Großer Saal" class="{{ $nxIn }} font-medium">
                        @error('name') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-hashtag" label="Kürzel *">
                        <input wire:model="kuerzel" type="text" placeholder="z.B. GOH" maxlength="20" class="{{ $nxInMn }} max-w-[10rem] uppercase">
                        @error('kuerzel') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-building-library" label="Site (Standort)">
                        {{-- Dieselbe Auswahl wie ueberall im Events-Modul statt eines nativen <select> --}}
                        @include('locations::partials.auswahl', [
                            'model'   => 'site_id',
                            'label'   => '— Kein Site —',
                            'options' => $allSites->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name])->values()->all(),
                            'aktiv'   => (string) ($site_id ?? ''),
                            'suchbar' => $allSites->count() > 8,
                            'voll'    => true,
                            'klein'   => true,
                            'breite'  => 'w-72',
                        ])
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-users" label="PAX Min / Max">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <input wire:model="pax_min" type="number" min="0" placeholder="Min" class="{{ $nxInMn }}">
                                @error('pax_min') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input wire:model="pax_max" type="number" min="0" placeholder="Max (inkl. Personal)" title="PAX Max inkl. Personal" class="{{ $nxInMn }}">
                                @error('pax_max') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-arrows-pointing-out" label="Größe (qm)">
                        <input wire:model="groesse_qm" type="number" step="0.01" min="0" placeholder="z.B. 400" class="{{ $nxInMn }} max-w-[10rem]">
                        @error('groesse_qm') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-identification" label="Hallennummer">
                        <input wire:model="hallennummer" type="text" maxlength="30" placeholder="z.B. 11" class="{{ $nxInMn }} max-w-[10rem]">
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-tag" label="Anlässe">
                        <input wire:model="anlaesseInput" type="text" placeholder="z.B. Hochzeit, Firmenfeier, Tagung" class="{{ $nxIn }}">
                        <p class="{{ $nxHint }}">Komma-getrennt</p>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-check-circle" label="Eigenschaften" class="!items-start">
                        <div class="space-y-1.5 py-1">
                            <label class="flex cursor-pointer select-none items-center gap-2 text-xs text-[color:var(--nx-text)]">
                                <input wire:model="barrierefrei" type="checkbox" class="h-4 w-4 cursor-pointer rounded-[4px] accent-[var(--nx-accent)]">
                                <span>Barrierefrei</span>
                            </label>
                            <label class="flex cursor-pointer select-none items-center gap-2 text-xs text-[color:var(--nx-text)]">
                                <input wire:model="mehrfachbelegung" type="checkbox" class="h-4 w-4 cursor-pointer rounded-[4px] accent-[var(--nx-accent)]">
                                <span>Mehrfachbelegung erlaubt</span>
                                <span class="text-[color:var(--nx-faint)]">– Raum kann an einem Tag mehrfach gebucht werden</span>
                            </label>
                        </div>
                    </x-nx-property-row>
                </div>
            </x-locations::kachel>

            {{-- ===== Texte ===== --}}
            <x-locations::kachel title="Texte" subtitle="Besonderheit und Beschreibung für Kunden">
                <div class="p-2 space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-sparkles" label="Besonderheit" class="!items-start">
                        <textarea wire:model="besonderheit" rows="2" placeholder="z.B. 3 verfahrbare Kronleuchter" class="{{ $nxIn }}"></textarea>
                        <p class="{{ $nxHint }}">Kurze, prägnante Hervorhebung (1–2 Sätze).</p>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-bars-3-bottom-left" label="Beschreibung" class="!items-start">
                        <textarea wire:model="beschreibung" rows="6" placeholder="Längere Beschreibung der Location für Kunden — Geschichte, Charakter, Besonderheiten…" class="{{ $nxIn }}"></textarea>
                        @error('beschreibung') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                        <p class="{{ $nxHint }}">Marketing-Text / Historie / Kundeninfo. Längerer Fließtext, später für Angebote, Web-Auftritt etc. nutzbar.</p>
                    </x-nx-property-row>
                </div>
            </x-locations::kachel>

            {{-- ===== Adresse & Karte ===== --}}
            <x-locations::kachel title="Adresse & Karte" subtitle="Standort und Geocoding">
                @if($latitude !== null && $longitude !== null)
                    <x-slot name="action">
                        <x-nx-button type="button" wire:click="clearCoordinates">
                            @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                            <span>Position entfernen</span>
                        </x-nx-button>
                    </x-slot>
                @endif

                <div
                    x-data="locationMap({
                        initialLat: @js($latitude),
                        initialLng: @js($longitude),
                    })"
                    x-init="boot()"
                    class="space-y-2 p-2"
                >
                    <div class="relative z-[1000]">
                        <input
                            wire:model.live.debounce.400ms="adresse"
                            type="text"
                            placeholder="Straße Nr., PLZ Ort"
                            autocomplete="off"
                            class="{{ $nxIn }}"
                        />
                        <div wire:loading wire:target="adresse,searchAddress"
                             class="absolute right-3 top-1/2 -translate-y-1/2 text-[color:var(--nx-muted)]">
                            @svg('heroicon-o-arrow-path', 'w-4 h-4 animate-spin')
                        </div>

                        @if(!empty($addressSuggestions))
                            <ul class="absolute left-0 right-0 top-full z-[1100] m-0 mt-1 max-h-60 list-none overflow-y-auto rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] p-0 py-1 shadow-[var(--nx-shadow-pop)]">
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

                    <div wire:ignore class="relative z-0">
                        <div x-ref="mapContainer"
                             class="h-56 w-full overflow-hidden rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)]"></div>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        @if($latitude !== null && $longitude !== null)
                            <span class="font-mono tabular-nums text-[color:var(--nx-muted)]">
                                {{ number_format($latitude, 6) }}, {{ number_format($longitude, 6) }}
                            </span>
                        @else
                            <span class="text-[color:var(--nx-faint)]">Tipp: Adresse eingeben und einen Vorschlag auswählen, um die Karte zu setzen.</span>
                        @endif
                        <span class="text-[color:var(--nx-faint)]">Karte: © OpenStreetMap</span>
                    </div>
                </div>
            </x-locations::kachel>

            {{-- ===== Bestuhlungsoptionen ===== --}}
            <x-locations::kachel title="Bestuhlungsoptionen"
                :subtitle="count($seatingRows) . ' ' . (count($seatingRows) === 1 ? 'Option' : 'Optionen') . ' · Kapazitäten je Bestuhlung (ca.-Werte)'">
                <x-slot name="action">
                    <x-nx-button type="button" wire:click="addSeatingRow">
                        @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                        <span>Zeile</span>
                    </x-nx-button>
                </x-slot>

                @if(empty($seatingRows))
                    <x-nx-empty icon="heroicon-o-squares-2x2">Noch keine Bestuhlungsoptionen gepflegt</x-nx-empty>
                @else
                    <div class="{{ $kopf }} grid-cols-[1fr_120px_32px]">
                        <span class="px-2">Bestuhlung</span>
                        <span class="px-2 text-right">bis zu PAX</span>
                        <span></span>
                    </div>
                    @foreach($seatingRows as $i => $row)
                        <div class="{{ $zeile }} grid-cols-[1fr_120px_32px]" wire:key="seating-{{ $row['_key'] ?? $i }}">
                            <input wire:model="seatingRows.{{ $i }}.label" type="text" placeholder="z.B. Reihenbestuhlung" class="{{ $feld }}">
                            <input wire:model="seatingRows.{{ $i }}.pax_max_ca" type="number" min="0" placeholder="PAX" class="{{ $feldZahl }}">
                            <button type="button" wire:click="removeSeatingRow({{ $i }})" title="Zeile entfernen" class="{{ $zeileLoeschen }}">
                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                            </button>
                        </div>
                    @endforeach
                @endif
                <p class="m-0 border-t border-[color:var(--nx-line)] px-4 py-2 text-xs text-[color:var(--nx-faint)]">Reine ca.-Hinweise. Mischformen aus runden/eckigen Tischen sind nicht abgebildet.</p>
            </x-locations::kachel>

            {{-- ===== Mietpreise ===== --}}
            <x-locations::kachel title="Mietpreise"
                :subtitle="count($pricingRows) . ' ' . (count($pricingRows) === 1 ? 'Preis' : 'Preise') . ' · netto pro Tag-Typ'">
                <x-slot name="action">
                    <x-nx-button type="button" wire:click="addPricingRow">
                        @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                        <span>Zeile</span>
                    </x-nx-button>
                </x-slot>

                @if(empty($pricingRows))
                    <x-nx-empty icon="heroicon-o-banknotes">Noch keine Mietpreise gepflegt</x-nx-empty>
                @else
                    <div class="{{ $kopf }} grid-cols-[1fr_110px_1fr_190px_32px]">
                        <span class="px-2">Tag-Typ</span>
                        <span class="px-2 text-right">Preis €</span>
                        <span class="px-2">Label</span>
                        <span class="px-2">Artikel</span>
                        <span></span>
                    </div>
                    @foreach($pricingRows as $i => $row)
                        <div class="{{ $zeile }} grid-cols-[1fr_110px_1fr_190px_32px]" wire:key="pricing-{{ $row['_key'] ?? $i }}">
                            <input wire:model="pricingRows.{{ $i }}.day_type_label" type="text" placeholder="z.B. Veranstaltungstag" class="{{ $feld }}">
                            <input wire:model="pricingRows.{{ $i }}.price_net" type="number" step="0.01" min="0" placeholder="0,00" class="{{ $feldZahl }}">
                            <input wire:model="pricingRows.{{ $i }}.label" type="text" placeholder="Optionales Label" class="{{ $feld }}">
                            <div class="flex items-center gap-0.5">
                                <input wire:model="pricingRows.{{ $i }}.article_number" type="text" maxlength="30"
                                       placeholder="Artikelnr."
                                       title="Artikelnummer aus Events-Stamm. Suche per Lupe."
                                       class="{{ $feld }} min-w-0 flex-1 font-mono">
                                <button type="button" wire:click="openArticlePicker({{ $i }})" title="Artikel suchen" class="{{ $iconKnopf }}">
                                    @svg('heroicon-o-magnifying-glass', 'w-3.5 h-3.5')
                                </button>
                                @if(!empty($row['article_number']))
                                    <button type="button" wire:click="clearArticleNumber({{ $i }})" title="Artikel-Verknüpfung entfernen" class="{{ $iconKnopf }}">
                                        @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                                    </button>
                                @endif
                            </div>
                            <button type="button" wire:click="removePricingRow({{ $i }})" title="Zeile entfernen" class="{{ $zeileLoeschen }}">
                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                            </button>
                        </div>
                    @endforeach
                @endif
                <p class="m-0 border-t border-[color:var(--nx-line)] px-4 py-2 text-xs text-[color:var(--nx-faint)]">Tag-Typ-Volltext muss mit den Tages-Typen aus den Events-Settings übereinstimmen (z.B. „Veranstaltungstag", „Aufbautag"). Optionale Artikelnummer verknüpft mit dem Events-Artikelstamm — bei der Einbuchung werden Gruppe, Name, MwSt, EK und Procurement-Type vom Artikel übernommen; der Preis bleibt aus dem Pricing-Eintrag.</p>
            </x-locations::kachel>

            {{-- ===== Add-ons ===== --}}
            <x-locations::kachel title="Add-ons"
                :subtitle="count($addonRows) . ' ' . (count($addonRows) === 1 ? 'Zusatzleistung' : 'Zusatzleistungen') . ' · optional buchbar'">
                <x-slot name="action">
                    <x-nx-button type="button" wire:click="addAddonRow">
                        @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                        <span>Zeile</span>
                    </x-nx-button>
                </x-slot>

                @if(empty($addonRows))
                    <x-nx-empty icon="heroicon-o-puzzle-piece">Noch keine Add-ons gepflegt</x-nx-empty>
                @else
                    <div class="{{ $kopf }} grid-cols-[1fr_110px_130px_190px_56px_32px]">
                        <span class="px-2">Bezeichnung</span>
                        <span class="px-2 text-right">Preis €</span>
                        <span class="px-2">Einheit</span>
                        <span class="px-2">Artikel</span>
                        <span>Aktiv</span>
                        <span></span>
                    </div>
                    @foreach($addonRows as $i => $row)
                        <div class="{{ $zeile }} grid-cols-[1fr_110px_130px_190px_56px_32px]" wire:key="addon-{{ $row['_key'] ?? $i }}">
                            <input wire:model="addonRows.{{ $i }}.label" type="text" placeholder="z.B. Heizung" class="{{ $feld }}">
                            <input wire:model="addonRows.{{ $i }}.price_net" type="number" step="0.01" min="0" placeholder="0,00" class="{{ $feldZahl }}">
                            @include('locations::partials.auswahl', [
                                'model'   => 'addonRows.' . $i . '.unit',
                                'label'   => 'Einheit',
                                'options' => $einheiten,
                                'aktiv'   => (string) ($row['unit'] ?? ''),
                                'kompakt' => true,
                                'leerbar' => false,
                                'breite'  => 'w-40',
                            ])
                            <div class="flex items-center gap-0.5">
                                <input wire:model="addonRows.{{ $i }}.article_number" type="text" maxlength="30"
                                       placeholder="Artikelnr."
                                       title="Artikelnummer aus Events-Stamm. Suche per Lupe."
                                       class="{{ $feld }} min-w-0 flex-1 font-mono">
                                <button type="button" wire:click="openArticlePicker({{ $i }}, 'addon')" title="Artikel suchen" class="{{ $iconKnopf }}">
                                    @svg('heroicon-o-magnifying-glass', 'w-3.5 h-3.5')
                                </button>
                                @if(!empty($row['article_number']))
                                    <button type="button" wire:click="clearArticleNumber({{ $i }}, 'addon')" title="Artikel-Verknüpfung entfernen" class="{{ $iconKnopf }}">
                                        @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
                                    </button>
                                @endif
                            </div>
                            <label class="flex cursor-pointer select-none items-center" title="Add-on aktiv">
                                <input wire:model="addonRows.{{ $i }}.is_active" type="checkbox" class="h-4 w-4 cursor-pointer rounded-[4px] accent-[var(--nx-accent)]">
                            </label>
                            <button type="button" wire:click="removeAddonRow({{ $i }})" title="Zeile entfernen" class="{{ $zeileLoeschen }}">
                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                            </button>
                        </div>
                    @endforeach
                @endif
                <p class="m-0 border-t border-[color:var(--nx-line)] px-4 py-2 text-xs text-[color:var(--nx-faint)]">Optionale Artikelnummer verknüpft mit dem Events-Artikelstamm — bei der Einbuchung werden Gruppe, Name, MwSt, EK und Procurement-Type vom Artikel übernommen; der Preis bleibt aus dem Add-on-Eintrag, die Menge aus der Einheit oder dem User-Override.</p>
            </x-locations::kachel>

            {{-- ===== Sperrzeiten ===== --}}
            <x-locations::kachel title="Sperrzeiten"
                :subtitle="count($blockingRows) . ' ' . (count($blockingRows) === 1 ? 'Sperrzeit' : 'Sperrzeiten') . ' · Tage, an denen die Location nicht buchbar ist'">
                @forelse($blockingRows as $row)
                    <div class="group flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-2.5 transition-colors hover:bg-[color:var(--nx-hover)]"
                         wire:key="blocking-{{ $row['uuid'] }}">
                        @svg('heroicon-o-no-symbol', 'w-4 h-4 shrink-0 text-[color:var(--nx-danger)]')
                        <span class="shrink-0 whitespace-nowrap text-xs font-semibold tabular-nums text-[color:var(--nx-text)]">
                            {{ \Carbon\Carbon::parse($row['start_date'])->format('d.m.Y') }}
                            @if($row['end_date'] !== $row['start_date'])
                                – {{ \Carbon\Carbon::parse($row['end_date'])->format('d.m.Y') }}
                            @endif
                        </span>
                        <span class="min-w-0 flex-1 truncate text-xs text-[color:var(--nx-muted)]">{{ $row['reason'] ?: '—' }}</span>
                        <button type="button" title="Sperrzeit löschen"
                                x-on:click="await $locationsConfirm('Sperrzeit wirklich löschen?') && $wire.deleteBlocking({{ (int) $row['id'] }})"
                                class="{{ $zeileLoeschen }}">
                            @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                        </button>
                    </div>
                @empty
                    <x-nx-empty icon="heroicon-o-no-symbol" class="border-b border-[color:var(--nx-line)]">Keine Sperrzeiten hinterlegt</x-nx-empty>
                @endforelse

                {{-- Hinzufuegen-Zeile: eine Schrift, eine Knopfform --}}
                <div class="grid grid-cols-[150px_150px_1fr_auto] items-start gap-2 px-4 py-3">
                    <div>
                        <input wire:model="newBlockingStart" type="date" title="Von" class="{{ $neuFeld }} tabular-nums">
                        @error('newBlockingStart') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                    </div>
                    <input wire:model="newBlockingEnd" type="date" title="Bis (optional — leer = Eintages-Sperre)" class="{{ $neuFeld }} tabular-nums">
                    <input wire:model="newBlockingReason" type="text" maxlength="255" placeholder="Grund (z.B. Renovierung)" class="{{ $neuFeld }}">
                    <x-nx-button type="button" size="md" wire:click="addBlocking">
                        @svg('heroicon-o-plus', 'w-3.5 h-3.5')
                        <span>Sperren</span>
                    </x-nx-button>
                </div>
                <p class="m-0 border-t border-[color:var(--nx-line)] px-4 py-2 text-xs text-[color:var(--nx-faint)]">Gesperrte Tage gelten im Verfügbarkeits-Check und in der Auslastung als nicht buchbar (z.B. Renovierung, Eigenveranstaltung). Tagesgenau, beide Grenzen inklusive.</p>
            </x-locations::kachel>

            {{-- ===== Grundriss ===== --}}
            <x-locations::kachel title="Grundriss" :subtitle="$grundrissFileName ?: 'Grundriss-Datei (S3)'">
                <div class="p-2 space-y-2">
                    @if($grundrissPath)
                        <div class="flex items-center gap-2 rounded-[8px] border border-[color:var(--nx-line)] px-3 py-2">
                            @svg('heroicon-o-document', 'w-4 h-4 shrink-0 text-[color:var(--nx-muted)]')
                            <span class="line-clamp-1 flex-1 text-xs text-[color:var(--nx-text)]">Grundriss hinterlegt</span>
                            @if($this->grundrissUrl)
                                <x-nx-button :href="$this->grundrissUrl" target="_blank" rel="noopener">
                                    @svg('heroicon-o-arrow-top-right-on-square', 'w-3.5 h-3.5')
                                    <span>Anzeigen</span>
                                </x-nx-button>
                            @endif
                            <x-nx-button type="button" variant="danger"
                                x-on:click="await $locationsConfirm('Grundriss wirklich entfernen?') && $wire.deleteGrundriss()">
                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                <span>Entfernen</span>
                            </x-nx-button>
                        </div>
                    @endif

                    <div>
                        <div x-data="{ over: false }"
                             @dragover.prevent.stop="over = true"
                             @dragleave.prevent.stop="over = false"
                             @drop.prevent.stop="
                                 over = false;
                                 if (!$event.dataTransfer.files.length) return;
                                 const dt = new DataTransfer();
                                 dt.items.add($event.dataTransfer.files[0]);
                                 $refs.input.files = dt.files;
                                 $refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                             "
                             @click="$refs.input.click()"
                             :class="over ? '{{ $dropzoneAn }}' : '{{ $dropzoneAus }}'"
                             class="{{ $dropzone }}">
                            <input type="file"
                                   wire:model="grundriss"
                                   x-ref="input"
                                   accept=".pdf,.png,.jpg,.jpeg,.webp,application/pdf,image/png,image/jpeg,image/webp"
                                   class="sr-only">
                            <div class="flex items-center justify-center gap-2 text-xs text-[color:var(--nx-muted)]">
                                @svg('heroicon-o-cloud-arrow-up', 'w-4 h-4')
                                <span>Datei hierher ziehen oder klicken</span>
                            </div>
                        </div>
                        <div wire:loading wire:target="grundriss,updatedGrundriss" class="mt-1 flex items-center gap-1 text-xs text-[color:var(--nx-muted)]">
                            @svg('heroicon-o-arrow-path', 'w-3 h-3 animate-spin')
                            Upload läuft …
                        </div>
                        @error('grundriss') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                        <p class="m-0 mt-1 text-xs text-[color:var(--nx-faint)]">PDF, PNG, JPG oder WEBP (max. 20 MB). Wird im S3-Bucket abgelegt, nicht in der Datenbank.</p>
                    </div>
                </div>
            </x-locations::kachel>

            {{-- ===== Weitere Assets (ContextFile-basiert) ===== --}}
            <x-locations::kachel title="Weitere Assets" subtitle="Buffetstationen, Bestuhlungspläne, Fotos">
                @php
                    $assetSections = [
                        ['cat' => 'buffet',              'label' => 'Buffetstationen',          'accept' => '.pdf,.png,.jpg,.jpeg,.webp,application/pdf,image/png,image/jpeg,image/webp', 'hint' => 'PDF, PNG, JPG oder WEBP, max. 20 MB pro Datei. Mehrfachauswahl möglich.'],
                        ['cat' => 'seating_plans',       'label' => 'Bestuhlungspläne',         'accept' => '.pdf,.png,.jpg,.jpeg,.webp,application/pdf,image/png,image/jpeg,image/webp', 'hint' => 'PDF, PNG, JPG oder WEBP, max. 20 MB pro Datei.'],
                        ['cat' => 'photos_with_seating', 'label' => 'Fotos mit Bestuhlung',     'accept' => '.png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp',                       'hint' => 'PNG, JPG oder WEBP, max. 15 MB pro Foto.'],
                        ['cat' => 'photos_empty',        'label' => 'Fotos der leeren Location','accept' => '.png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp',                       'hint' => 'PNG, JPG oder WEBP, max. 15 MB pro Foto.'],
                    ];
                @endphp

                @foreach($assetSections as $sec)
                    @php
                        $contextFiles = $fileReferences[$sec['cat']] ?? [];
                        $legacyFiles = $legacyAssetFiles[$sec['cat']] ?? [];
                        $hasContextFiles = !empty($contextFiles);
                        $hasLegacyFiles = !empty($legacyFiles);
                    @endphp

                    {{-- Gruppenstreifen wie die Tageszeile in Raeume und Ablauf --}}
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] px-4 py-1.5 {{ !$loop->first ? 'border-t' : '' }}">
                        @svg('heroicon-o-photo', 'w-3.5 h-3.5 text-[color:var(--nx-faint)]')
                        <span class="text-xs font-semibold text-[color:var(--nx-muted)]">{{ $sec['label'] }}</span>
                        <span class="ml-auto text-xs tabular-nums text-[color:var(--nx-faint)]">{{ count($contextFiles) + count($legacyFiles) }}</span>
                    </div>

                    <div class="space-y-2 px-2 py-3">
                        {{-- ContextFile-basierte Dateien --}}
                        @if($hasContextFiles)
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                @foreach($contextFiles as $f)
                                    @php $isHighlight = (bool) ($f['meta']['highlight'] ?? false); @endphp
                                    <div class="relative overflow-hidden rounded-[8px] border bg-[color:var(--nx-surface)] transition-colors
                                                {{ $isHighlight ? 'border-[color:var(--nx-warning)]' : 'border-[color:var(--nx-line)]' }}">
                                        @if(($f['is_image'] ?? false) && ($f['thumbnail'] ?? $f['url'] ?? null))
                                            <a href="{{ $f['url'] }}" target="_blank" rel="noopener" class="block bg-[color:var(--nx-bg)]">
                                                <img src="{{ $f['thumbnail'] ?? $f['url'] }}" alt="{{ $f['title'] ?? '' }}"
                                                     class="h-24 w-full object-cover transition-opacity hover:opacity-90">
                                            </a>
                                        @else
                                            <div class="flex h-24 items-center justify-center bg-[color:var(--nx-bg)] text-[color:var(--nx-faint)]">
                                                @svg('heroicon-o-document', 'w-8 h-8')
                                            </div>
                                        @endif

                                        {{-- Highlight-Toggle: nur fuer Bilder sinnvoll --}}
                                        @if($f['is_image'] ?? false)
                                            <button type="button"
                                                    wire:click="toggleFileHighlight({{ $f['id'] }})"
                                                    title="{{ $isHighlight ? 'Highlight entfernen' : 'Als Highlight markieren (kommt garantiert ins Booklet)' }}"
                                                    class="absolute right-1 top-1 rounded-full p-1 shadow-[var(--nx-shadow-pop)] transition-colors
                                                           {{ $isHighlight
                                                               ? 'bg-[color:var(--nx-warning)] text-white'
                                                               : 'bg-[color:var(--nx-surface)] text-[color:var(--nx-faint)] hover:text-[color:var(--nx-warning)]' }}">
                                                @if($isHighlight)
                                                    @svg('heroicon-s-star', 'w-3.5 h-3.5')
                                                @else
                                                    @svg('heroicon-o-star', 'w-3.5 h-3.5')
                                                @endif
                                            </button>
                                        @endif

                                        <div class="flex items-center gap-1 px-2 py-1 text-xs">
                                            @if($f['url'] ?? null)
                                                <a href="{{ $f['url'] }}" target="_blank" rel="noopener"
                                                   class="flex-1 truncate text-[color:var(--nx-text)] no-underline hover:underline"
                                                   title="{{ $f['title'] ?? '' }}">
                                                    {{ $f['title'] ?? 'Datei' }}
                                                </a>
                                            @else
                                                <span class="flex-1 truncate text-[color:var(--nx-muted)]">{{ $f['title'] ?? 'Datei' }}</span>
                                            @endif
                                            <button type="button" title="Datei entfernen"
                                                    x-on:click="await $locationsConfirm('Datei wirklich entfernen?') && $wire.deleteFile({{ (int) $f['id'] }})"
                                                    class="rounded p-1 text-[color:var(--nx-faint)] transition-colors hover:bg-[rgba(224,49,49,.08)] hover:text-[color:var(--nx-danger)]">
                                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Legacy S3-Dateien (read-only Fallback) --}}
                        @if($hasLegacyFiles)
                            @if($hasContextFiles)
                                <div class="flex items-center gap-2 rounded-[6px] bg-[rgba(232,89,12,.09)] px-2.5 py-1.5 text-xs text-[color:var(--nx-warning)]">
                                    @svg('heroicon-o-exclamation-triangle', 'w-3.5 h-3.5 shrink-0')
                                    <span>Legacy-Dateien (S3): werden nach Migration in das neue System entfernt.</span>
                                </div>
                            @endif
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                @foreach($legacyFiles as $f)
                                    <div class="overflow-hidden rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] {{ $hasContextFiles ? 'opacity-60' : '' }}">
                                        @if($f['is_image'] && $f['url'])
                                            <a href="{{ $f['url'] }}" target="_blank" rel="noopener" class="block bg-[color:var(--nx-bg)]">
                                                <img src="{{ $f['url'] }}" alt="{{ $f['filename'] }}"
                                                     class="h-24 w-full object-cover transition-opacity hover:opacity-90">
                                            </a>
                                        @else
                                            <div class="flex h-24 items-center justify-center bg-[color:var(--nx-bg)] text-[color:var(--nx-faint)]">
                                                @svg('heroicon-o-document', 'w-8 h-8')
                                            </div>
                                        @endif
                                        <div class="flex items-center gap-1 px-2 py-1 text-xs">
                                            @if($f['url'])
                                                <a href="{{ $f['url'] }}" target="_blank" rel="noopener"
                                                   class="flex-1 truncate text-[color:var(--nx-text)] no-underline hover:underline"
                                                   title="{{ $f['filename'] }}">
                                                    {{ $f['filename'] }}
                                                </a>
                                            @else
                                                <span class="flex-1 truncate text-[color:var(--nx-muted)]">{{ $f['filename'] }}</span>
                                            @endif
                                            <button type="button" title="Datei entfernen"
                                                    x-on:click="await $locationsConfirm(@js('Datei „' . $f['filename'] . '“ wirklich entfernen?')) && $wire.deleteLegacyAssetFile(@js($sec['cat']), @js($f['filename']))"
                                                    class="rounded p-1 text-[color:var(--nx-faint)] transition-colors hover:bg-[rgba(224,49,49,.08)] hover:text-[color:var(--nx-danger)]">
                                                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Upload-Dropzone --}}
                        <div>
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
                                 :class="over ? '{{ $dropzoneAn }}' : '{{ $dropzoneAus }}'"
                                 class="{{ $dropzone }}">
                                <input type="file"
                                       multiple
                                       wire:model="newUploadFiles"
                                       x-ref="input"
                                       accept="{{ $sec['accept'] }}"
                                       class="sr-only">
                                <div class="flex items-center justify-center gap-2 text-xs text-[color:var(--nx-muted)]">
                                    @svg('heroicon-o-cloud-arrow-up', 'w-4 h-4')
                                    <span>Dateien hierher ziehen oder klicken (Mehrfachauswahl)</span>
                                </div>
                            </div>
                            @if(!empty($newUploadFiles))
                                <div class="mt-2 flex items-center gap-2">
                                    <span class="text-xs text-[color:var(--nx-muted)]">{{ count($newUploadFiles) }} Datei(en) ausgewählt</span>
                                    <x-nx-button type="button" variant="primary" wire:click="uploadFiles('{{ $sec['cat'] }}')">
                                        @svg('heroicon-o-cloud-arrow-up', 'w-3.5 h-3.5')
                                        <span>Hochladen</span>
                                    </x-nx-button>
                                </div>
                            @endif
                            <div wire:loading wire:target="uploadFiles" class="mt-1 flex items-center gap-1 text-xs text-[color:var(--nx-muted)]">
                                @svg('heroicon-o-arrow-path', 'w-3 h-3 animate-spin')
                                Upload läuft …
                            </div>
                            @error('newUploadFiles') <p class="{{ $nxErr }}">{{ $message }}</p> @enderror
                            <p class="m-0 mt-1 text-xs text-[color:var(--nx-faint)]">{{ $sec['hint'] }}</p>
                        </div>
                    </div>
                @endforeach
            </x-locations::kachel>

            {{-- ===== Kunden-Booklet ===== --}}
            <x-locations::kachel title="Kunden-Booklet" subtitle="Magazin-PDF zum Teilen mit Interessenten">
                <x-slot name="action">
                    <x-nx-button :href="route('locations.booklet.download', ['location' => $location->uuid])"
                        data-booklet-pdf
                        data-filename="{{ \Illuminate\Support\Str::slug($location->name ?: $location->kuerzel) }}-booklet.pdf"
                        title="Booklet als PDF für den internen Gebrauch">
                        @svg('heroicon-o-arrow-down-tray', 'w-3.5 h-3.5')
                        <span>PDF intern</span>
                    </x-nx-button>
                </x-slot>

                <div class="space-y-4 p-2">
                    @if(session('booklet_status'))
                        <div class="px-4 py-2.5 rounded-md bg-[rgba(47,158,68,.12)] border border-[rgba(47,158,68,.3)] text-sm text-[color:var(--nx-success)] flex items-center gap-2">
                            @svg('heroicon-o-check-circle', 'w-4 h-4 shrink-0')
                            {{ session('booklet_status') }}
                        </div>
                    @endif

                    {{-- Status-Block --}}
                    @if($location->bookletShareIsActive())
                        @php $url = $location->bookletPublicUrl(); @endphp
                        <div class="space-y-3 rounded-[8px] border border-[color:var(--nx-line)] p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-nx-badge variant="success" dot>Aktiver Link</x-nx-badge>
                                <span class="text-xs text-[color:var(--nx-muted)]">
                                    gültig bis
                                    <span class="font-semibold tabular-nums text-[color:var(--nx-text)]">
                                        {{ $location->booklet_share_expires_at?->format('d.m.Y H:i') ?? '—' }}
                                    </span>
                                </span>
                            </div>

                            <div class="flex items-center gap-2 rounded-[6px] border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-bg)] py-1 pl-3 pr-1">
                                <span class="line-clamp-1 flex-1 select-all font-mono text-xs text-[color:var(--nx-text)]">{{ $url }}</span>
                                <x-nx-button type="button"
                                    onclick="navigator.clipboard.writeText('{{ $url }}'); this.innerText='Kopiert ✓'; setTimeout(()=>this.innerText='Kopieren', 1500);">
                                    Kopieren
                                </x-nx-button>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <x-nx-button :href="$url" target="_blank" rel="noopener">
                                    @svg('heroicon-o-arrow-top-right-on-square', 'w-3.5 h-3.5')
                                    <span>Vorschau</span>
                                </x-nx-button>
                                <x-nx-button variant="primary"
                                    :href="route('locations.booklet.download', ['location' => $location->uuid])"
                                    data-booklet-pdf
                                    data-filename="{{ \Illuminate\Support\Str::slug($location->name ?: $location->kuerzel) }}-booklet.pdf">
                                    @svg('heroicon-o-arrow-down-tray', 'w-3.5 h-3.5')
                                    <span>PDF herunterladen</span>
                                </x-nx-button>
                                <span class="flex-1"></span>
                                <x-nx-button type="button" wire:click="extendBookletShare">Verlängern</x-nx-button>
                                <x-nx-button type="button"
                                    x-on:click="await $locationsConfirm('Neuen Link erzeugen? Der bisherige Link wird sofort ungültig.') && $wire.generateBookletShare()">
                                    Neu erzeugen
                                </x-nx-button>
                                <x-nx-button type="button" variant="danger"
                                    x-on:click="await $locationsConfirm('Kunden-Link sofort widerrufen?') && $wire.revokeBookletShare()">
                                    Widerrufen
                                </x-nx-button>
                            </div>
                        </div>
                    @elseif($location->hasBookletShare() && $location->bookletShareIsExpired())
                        <x-nx-callout variant="warning" title="Kunden-Link ist abgelaufen">
                            Abgelaufen am {{ $location->booklet_share_expires_at?->format('d.m.Y') }}. Erzeuge einen neuen Link, falls du das Booklet wieder teilen möchtest.
                        </x-nx-callout>
                    @else
                        <div class="rounded-[8px] border border-dashed border-[color:var(--nx-line-strong)]">
                            <x-nx-empty icon="heroicon-o-document-text">
                                <span class="block font-semibold text-[color:var(--nx-muted)]">Noch kein Kunden-Link aktiv</span>
                                <span class="mx-auto mt-1 block max-w-md">
                                    Erzeuge einen signierten Link, über den Kunden das Booklet als Web-Vorschau und PDF einsehen können. Der Link läuft automatisch ab und kann jederzeit widerrufen werden.
                                </span>
                            </x-nx-empty>
                        </div>
                    @endif

                    {{-- Gueltigkeit + Link erzeugen --}}
                    <div class="flex flex-wrap items-end gap-2 border-t border-[color:var(--nx-line)] pt-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[color:var(--nx-muted)]">Gültigkeit (Tage)</label>
                            <input type="number" min="1" max="365" wire:model="bookletValidDays" class="{{ $neuFeld }} !w-24 tabular-nums" />
                        </div>
                        @if(!$location->bookletShareIsActive())
                            <x-nx-button type="button" variant="primary" size="md" wire:click="generateBookletShare">
                                @svg('heroicon-o-link', 'w-3.5 h-3.5')
                                <span>Kunden-Link erzeugen</span>
                            </x-nx-button>
                        @endif
                    </div>

                    {{-- ===== Sektions-Auswahl ===== --}}
                    @php
                        $bookletSections = [
                            ['key' => 'show_site',             'label' => 'Site-Einleitung (Areal)',  'group' => 'inhalt'],
                            ['key' => 'show_beschreibung',     'label' => 'Beschreibungs-Text',       'group' => 'inhalt'],
                            ['key' => 'show_photos',           'label' => 'Fotos (Cover + Spread)',   'group' => 'inhalt'],
                            ['key' => 'show_grundriss',        'label' => 'Grundriss-Seite',          'group' => 'inhalt'],
                            ['key' => 'show_bestuhlungen',     'label' => 'Bestuhlungs-Optionen',     'group' => 'inhalt'],
                            ['key' => 'show_anlaesse',         'label' => 'Anlässe',                  'group' => 'inhalt'],
                            ['key' => 'show_adresse',          'label' => 'Adresse',                  'group' => 'inhalt'],
                            ['key' => 'show_hallennummer',     'label' => 'Hallennummer',             'group' => 'eckdaten'],
                            ['key' => 'show_mehrfachbelegung', 'label' => 'Mehrfachbelegung',         'group' => 'eckdaten'],
                            ['key' => 'show_barrierefrei',     'label' => 'Barrierefrei',             'group' => 'eckdaten'],
                            ['key' => 'show_mietpreise',       'label' => 'Mietpreise',               'group' => 'preise'],
                            ['key' => 'show_addons',           'label' => 'Add-ons',                  'group' => 'preise'],
                        ];
                        $groups = [
                            'inhalt'   => ['title' => 'Sektionen',  'subtitle' => 'Welche Magazin-Seiten erscheinen.'],
                            'eckdaten' => ['title' => 'Eckdaten',   'subtitle' => 'Felder im Eckdaten-Block. Name, PAX und Fläche sind immer drin.'],
                            'preise'   => ['title' => 'Preise',     'subtitle' => 'Standardmäßig aus — bei Aktivierung sind die Beträge im Kunden-PDF sichtbar.'],
                        ];
                        $bookletShowsPrices = ($bookletOptions['show_mietpreise'] ?? false) || ($bookletOptions['show_addons'] ?? false);
                    @endphp

                    <div class="border-t border-[color:var(--nx-line)] pt-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h4 class="m-0 text-xs font-semibold text-[color:var(--nx-text)]">Was soll im Booklet erscheinen?</h4>
                                <p class="m-0 mt-0.5 text-xs text-[color:var(--nx-faint)]">Änderungen wirken beim nächsten PDF bzw. der nächsten Vorschau.</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <x-nx-button type="button" wire:click="enableAllBookletOptions">
                                    @svg('heroicon-o-check-circle', 'w-3.5 h-3.5')
                                    <span>Alle an</span>
                                </x-nx-button>
                                <x-nx-button type="button"
                                    x-on:click="await $locationsConfirm('Wirklich alle Sektionen deaktivieren? Es bleiben nur Name, Kürzel, PAX und Fläche im Booklet.') && $wire.disableAllBookletOptions()">
                                    @svg('heroicon-o-x-circle', 'w-3.5 h-3.5')
                                    <span>Alle aus</span>
                                </x-nx-button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            @foreach($groups as $groupKey => $groupMeta)
                                <div class="space-y-1.5">
                                    <p class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">{{ $groupMeta['title'] }}</p>
                                    <p class="m-0 mb-1.5 text-xs leading-snug text-[color:var(--nx-faint)]">{{ $groupMeta['subtitle'] }}</p>
                                    @foreach(array_filter($bookletSections, fn($s) => $s['group'] === $groupKey) as $sec)
                                        @php $active = (bool) ($bookletOptions[$sec['key']] ?? false); @endphp
                                        <button type="button" wire:click="toggleBookletOption('{{ $sec['key'] }}')"
                                                class="flex w-full items-center gap-2 rounded-[6px] border bg-[color:var(--nx-surface)] px-2.5 py-1.5 text-left text-xs transition-colors
                                                       {{ $active
                                                           ? 'border-[color:var(--nx-accent)] font-semibold text-[color:var(--nx-text)]'
                                                           : 'border-[color:var(--nx-line-strong)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]' }}">
                                            <span class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-[4px] border
                                                         {{ $active
                                                             ? 'border-[color:var(--nx-accent)] bg-[color:var(--nx-accent)] text-[color:var(--nx-on-accent)]'
                                                             : 'border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)]' }}">
                                                @if($active) @svg('heroicon-s-check', 'w-3 h-3') @endif
                                            </span>
                                            <span class="flex-1 leading-tight">{{ $sec['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3 flex items-center gap-1.5 rounded-[6px] text-xs
                                    {{ $bookletShowsPrices
                                       ? 'bg-[rgba(232,89,12,.09)] px-2.5 py-1.5 text-[color:var(--nx-warning)]'
                                       : 'text-[color:var(--nx-faint)]' }}">
                            @if($bookletShowsPrices)
                                @svg('heroicon-o-exclamation-triangle', 'w-3.5 h-3.5 flex-shrink-0')
                                <span class="font-semibold">Preise sind aktiv – die Beträge stehen im Kunden-PDF.</span>
                            @else
                                <span>Mietpreise und Add-on-Kosten sind aus.</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ===== Lade-Overlay fuer den PDF-Render: dieselbe Flaeche wie x-nx-modal ===== --}}
                <div id="booklet-pdf-overlay" class="booklet-pdf-overlay" aria-hidden="true" role="dialog" aria-live="polite">
                    <div class="booklet-pdf-overlay__card">
                        <div class="booklet-pdf-overlay__spinner"></div>
                        <h3 class="booklet-pdf-overlay__title">PDF wird erzeugt</h3>
                        <p class="booklet-pdf-overlay__hint">Magazin layouten und Fotos einbetten —<br>das dauert ein paar Sekunden.</p>
                        <p class="booklet-pdf-overlay__error" data-error></p>
                    </div>
                </div>

                <style>
                    .booklet-pdf-overlay {
                        position: fixed;
                        inset: 0;
                        background: rgba(15, 15, 15, .32);
                        display: none;
                        align-items: center;
                        justify-content: center;
                        z-index: 9999;
                        opacity: 0;
                        transition: opacity 180ms ease;
                    }
                    .booklet-pdf-overlay.is-active {
                        display: flex;
                        opacity: 1;
                    }
                    .booklet-pdf-overlay__card {
                        background: var(--nx-surface);
                        border: 1px solid var(--nx-line);
                        border-radius: 12px;
                        padding: 32px 40px 28px;
                        max-width: 360px;
                        text-align: center;
                        box-shadow: var(--nx-shadow-pop);
                        color: var(--nx-text);
                    }
                    .booklet-pdf-overlay__spinner {
                        width: 40px;
                        height: 40px;
                        margin: 0 auto 16px;
                        border: 3px solid var(--nx-line);
                        border-top-color: var(--nx-accent);
                        border-radius: 50%;
                        animation: booklet-spin 800ms linear infinite;
                    }
                    @keyframes booklet-spin {
                        to { transform: rotate(360deg); }
                    }
                    .booklet-pdf-overlay__title {
                        margin: 0 0 6px;
                        font-size: 14px;
                        font-weight: 600;
                        color: var(--nx-text);
                    }
                    .booklet-pdf-overlay__hint {
                        margin: 0;
                        font-size: 12px;
                        line-height: 1.5;
                        color: var(--nx-muted);
                    }
                    .booklet-pdf-overlay__error {
                        margin: 14px 0 0;
                        font-size: 12px;
                        color: var(--nx-danger);
                        display: none;
                    }
                    .booklet-pdf-overlay.is-error .booklet-pdf-overlay__error {
                        display: block;
                    }
                    .booklet-pdf-overlay.is-error .booklet-pdf-overlay__spinner {
                        border-top-color: var(--nx-danger);
                        animation-play-state: paused;
                    }
                </style>

                <script>
                    (function () {
                        if (window.__bookletPdfOverlayBound) return;
                        window.__bookletPdfOverlayBound = true;

                        // Das Overlay bei jedem Klick frisch suchen: nach wire:navigate
                        // ist das Element ein anderes als beim ersten Binden.
                        function overlayEl() { return document.getElementById('booklet-pdf-overlay'); }

                        function show() {
                            const overlay = overlayEl();
                            if (!overlay) return;
                            const errorEl = overlay.querySelector('[data-error]');
                            overlay.classList.remove('is-error');
                            if (errorEl) errorEl.textContent = '';
                            overlay.classList.add('is-active');
                            overlay.setAttribute('aria-hidden', 'false');
                        }
                        function hide() {
                            const overlay = overlayEl();
                            if (!overlay) return;
                            overlay.classList.remove('is-active');
                            overlay.setAttribute('aria-hidden', 'true');
                        }
                        function fail(msg) {
                            const overlay = overlayEl();
                            if (!overlay) return;
                            const errorEl = overlay.querySelector('[data-error]');
                            overlay.classList.add('is-error');
                            if (errorEl) errorEl.textContent = msg;
                            setTimeout(hide, 4200);
                        }

                        document.addEventListener('click', async function (ev) {
                            const a = ev.target.closest('[data-booklet-pdf]');
                            if (!a) return;
                            ev.preventDefault();

                            const url = a.getAttribute('href');
                            const filename = a.dataset.filename || 'booklet.pdf';

                            show();
                            try {
                                const res = await fetch(url, { credentials: 'same-origin' });
                                if (!res.ok) throw new Error('HTTP ' + res.status);
                                const blob = await res.blob();
                                const dl = document.createElement('a');
                                dl.href = URL.createObjectURL(blob);
                                dl.download = filename;
                                document.body.appendChild(dl);
                                dl.click();
                                dl.remove();
                                URL.revokeObjectURL(dl.href);
                                hide();
                            } catch (e) {
                                fail('PDF konnte nicht erzeugt werden: ' + e.message);
                            }
                        });
                    })();
                </script>
            </x-locations::kachel>

        </form>

        {{-- ===== Dialog: Artikel auswaehlen ===== --}}
        <x-nx-modal wire:model="showArticlePickerModal" size="lg" :hideFooter="true">
            <x-slot name="header">Artikel auswählen</x-slot>

            <div class="space-y-3">
                <div class="relative">
                    <input
                        wire:model.live.debounce.300ms="articleSearchQuery"
                        type="text"
                        placeholder="Suchen nach Artikelnummer (Prefix) oder Name (enthält) …"
                        autocomplete="off"
                        class="h-9 w-full border bg-[color:var(--nx-surface)] border-[color:var(--nx-line-strong)] rounded-[6px] pl-9 pr-3 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]"
                    />
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[color:var(--nx-muted)]">
                        @svg('heroicon-o-magnifying-glass', 'w-4 h-4')
                    </span>
                    <div wire:loading wire:target="articleSearchQuery" class="absolute right-3 top-1/2 -translate-y-1/2 text-[color:var(--nx-muted)]">
                        @svg('heroicon-o-arrow-path', 'w-4 h-4 animate-spin')
                    </div>
                </div>

                @error('articleSearchQuery')
                    <div class="rounded-[6px] bg-[rgba(232,89,12,.09)] px-2.5 py-1.5 text-xs text-[color:var(--nx-warning)]">{{ $message }}</div>
                @enderror

                @if(empty($articleSearchResults))
                    <x-nx-empty icon="heroicon-o-magnifying-glass">Keine Artikel gefunden</x-nx-empty>
                @else
                    <div class="max-h-80 overflow-y-auto rounded-[8px] border border-[color:var(--nx-line)]">
                        <table class="w-full border-collapse text-xs">
                            <thead class="sticky top-0 bg-[color:var(--nx-surface)]">
                                <tr>
                                    <th class="border-b border-[color:var(--nx-line)] px-2.5 py-2 text-left text-xs font-medium text-[color:var(--nx-muted)]">Nr.</th>
                                    <th class="border-b border-[color:var(--nx-line)] px-2.5 py-2 text-left text-xs font-medium text-[color:var(--nx-muted)]">Name</th>
                                    <th class="border-b border-[color:var(--nx-line)] px-2.5 py-2 text-left text-xs font-medium text-[color:var(--nx-muted)]">Gruppe</th>
                                    <th class="border-b border-[color:var(--nx-line)] px-2.5 py-2 text-right text-xs font-medium text-[color:var(--nx-muted)]">VK</th>
                                    <th class="border-b border-[color:var(--nx-line)] px-2.5 py-2 text-center text-xs font-medium text-[color:var(--nx-muted)]">MwSt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($articleSearchResults as $a)
                                    <tr wire:click="pickArticle('{{ $a['article_number'] }}')"
                                        class="cursor-pointer border-b border-[color:var(--nx-line)] transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                                        <td class="px-2.5 py-1.5 font-mono font-semibold text-[color:var(--nx-text)]">{{ $a['article_number'] }}</td>
                                        <td class="px-2.5 py-1.5">
                                            <span class="line-clamp-1 text-[color:var(--nx-text)]">{{ $a['name'] }}</span>
                                        </td>
                                        <td class="px-2.5 py-1.5 text-[color:var(--nx-muted)]">{{ $a['group_name'] ?? '—' }}</td>
                                        <td class="px-2.5 py-1.5 text-right tabular-nums text-[color:var(--nx-muted)]">
                                            {{ number_format((float) $a['vk'], 2, ',', '.') }} €
                                        </td>
                                        <td class="px-2.5 py-1.5 text-center text-[color:var(--nx-muted)]">{{ $a['mwst'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="m-0 text-xs text-[color:var(--nx-faint)]">
                        Beim Einbuchen werden Gruppe, Name, MwSt, EK und Procurement-Type vom Artikel übernommen. Der Preis bleibt aus dem Pricing-Eintrag.
                    </p>
                @endif

                <div class="flex justify-end border-t border-[color:var(--nx-line)] pt-4">
                    <x-nx-button type="button" wire:click="closeArticlePicker">Abbrechen</x-nx-button>
                </div>
            </div>
        </x-nx-modal>
    </x-ui-page-container>

    @once
        <script>
            window.locationMap = function (config) {
                return {
                    config,
                    map: null,
                    marker: null,
                    async boot() {
                        await this.waitForLeaflet();

                        window.Livewire.on('locations:map-update', (payload) => {
                            const data = Array.isArray(payload) ? payload[0] : payload;
                            this.updateMarker(data?.lat ?? null, data?.lng ?? null);
                        });

                        this.$nextTick(() => this.initMap());
                    },
                    waitForLeaflet() {
                        if (window.L) return Promise.resolve();
                        return new Promise((resolve) => {
                            const iv = setInterval(() => {
                                if (window.L) { clearInterval(iv); resolve(); }
                            }, 50);
                        });
                    },
                    initMap() {
                        const lat = this.$wire.latitude ?? this.config.initialLat;
                        const lng = this.$wire.longitude ?? this.config.initialLng;
                        const hasCoords = lat !== null && lng !== null;

                        this.map = L.map(this.$refs.mapContainer, {
                            center: hasCoords ? [lat, lng] : [51.1657, 10.4515],
                            zoom: hasCoords ? 15 : 6,
                            scrollWheelZoom: false,
                        });

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
                        }).addTo(this.map);

                        if (hasCoords) {
                            this.marker = L.marker([lat, lng]).addTo(this.map);
                        }
                    },
                    updateMarker(lat, lng) {
                        if (!this.map) return;
                        if (lat !== null && lat !== undefined && lng !== null && lng !== undefined) {
                            if (this.marker) {
                                this.marker.setLatLng([lat, lng]);
                            } else {
                                this.marker = L.marker([lat, lng]).addTo(this.map);
                            }
                            this.map.setView([lat, lng], 15);
                        } else if (this.marker) {
                            this.marker.remove();
                            this.marker = null;
                        }
                    },
                };
            };
        </script>
    @endonce
</x-ui-page>

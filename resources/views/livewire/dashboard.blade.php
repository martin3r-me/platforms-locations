<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Locations" icon="heroicon-o-home" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Locations', 'href' => route('locations.dashboard'), 'icon' => 'map-pin'],
            ['label' => 'Dashboard'],
        ]">
            <x-nx-button variant="secondary" :href="route('locations.manage')" wire:navigate>
                <span class="flex items-center gap-2">
                    @svg('heroicon-o-list-bullet', 'w-4 h-4')
                    Alle Locations
                </span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container>
        <div class="space-y-6">

            {{-- Kennzahlen: dieselben Kacheln wie im Events-Dashboard (x-nx-stat im
                 Raster), damit beide Module gleich beginnen. --}}
            <x-nx-stat-grid>
                <x-nx-stat label="Locations" :value="number_format($totalLocations, 0, ',', '.')" hint="insgesamt"
                    icon="heroicon-o-map-pin" accent="var(--nx-accent)"
                    :href="route('locations.manage')" wire:navigate />
                <x-nx-stat label="Sites" :value="number_format($uniqueSites, 0, ',', '.')" hint="Standorte"
                    icon="heroicon-o-building-library" accent="var(--nx-info)"
                    :href="route('locations.sites')" wire:navigate />
                <x-nx-stat label="Kapazität" :value="number_format($totalCapacity, 0, ',', '.')" hint="PAX gesamt"
                    icon="heroicon-o-users" accent="var(--nx-success)" />
                <x-nx-stat label="Mehrfachbelegung" :value="number_format($multiUseLocations, 0, ',', '.')" hint="Locations"
                    icon="heroicon-o-arrow-path" accent="var(--nx-muted)" />
            </x-nx-stat-grid>

            {{-- Zwei Karten nebeneinander wie im Events-Dashboard. Beide stehen auch
                 dann da, wenn nichts drin ist. --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

                {{-- Sites nach Kapazitaet --}}
                <x-nx-card flush class="lg:col-span-2">
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                        @svg('heroicon-o-building-library', 'w-4 h-4 text-[color:var(--nx-muted)]')
                        <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Sites nach Kapazität</h2>
                        <a href="{{ route('locations.sites') }}" wire:navigate class="ml-auto text-xs text-[color:var(--nx-muted)] transition-colors hover:text-[color:var(--nx-text)]">Alle</a>
                    </div>
                    <div>
                        @php $maxSiteCapacity = (int) $siteBreakdown->max('capacity'); @endphp
                        @forelse($siteBreakdown as $group)
                            @php
                                $share = $maxSiteCapacity > 0 ? round($group['capacity'] / $maxSiteCapacity * 100) : 0;
                                $url   = $group['uuid'] ? route('locations.sites.show', $group['uuid']) : null;
                                // Gruppe "Ohne Site" hat kein Ziel -> als div rendern statt als Link
                                $tag   = $url ? 'a' : 'div';
                            @endphp
                            <{{ $tag }}
                                @if($url) href="{{ $url }}" wire:navigate @endif
                                class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-2.5 no-underline transition-colors last:border-0 {{ $url ? 'hover:bg-[color:var(--nx-hover)]' : '' }}">
                                <span class="w-1/3 min-w-0 truncate text-sm font-medium text-[color:var(--nx-text)]">{{ $group['name'] }}</span>
                                <span class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-[color:var(--nx-bg)]">
                                    <span class="block h-full rounded-full bg-[color:var(--nx-accent)]" style="width: {{ $share }}%"></span>
                                </span>
                                <span class="w-36 shrink-0 whitespace-nowrap text-right text-xs tabular-nums text-[color:var(--nx-faint)]">
                                    {{ $group['count'] }}× · {{ number_format($group['capacity'], 0, ',', '.') }} PAX
                                </span>
                            </{{ $tag }}>
                        @empty
                            <x-nx-empty icon="heroicon-o-building-library">
                                Noch keine Sites gepflegt
                                <x-slot name="action">
                                    <a href="{{ route('locations.sites') }}" wire:navigate class="text-xs text-[color:var(--nx-text)] hover:underline">Sites verwalten</a>
                                </x-slot>
                            </x-nx-empty>
                        @endforelse
                    </div>
                </x-nx-card>

                {{-- Groesste Locations --}}
                <x-nx-card flush>
                    <div class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-3">
                        @svg('heroicon-o-map-pin', 'w-4 h-4 text-[color:var(--nx-muted)]')
                        <h2 class="m-0 text-xs font-semibold text-[color:var(--nx-muted)]">Größte Locations</h2>
                        <a href="{{ route('locations.manage') }}" wire:navigate class="ml-auto text-xs text-[color:var(--nx-muted)] transition-colors hover:text-[color:var(--nx-text)]">Alle</a>
                    </div>
                    <div>
                        @forelse($topLocations as $loc)
                            <a href="{{ route('locations.show', $loc['uuid']) }}" wire:navigate wire:key="dash-loc-{{ $loc['uuid'] }}"
                               class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-2.5 no-underline transition-colors last:border-0 hover:bg-[color:var(--nx-hover)]">
                                <span class="shrink-0 rounded bg-[color:var(--nx-bg)] px-1.5 py-0.5 font-mono text-xs font-bold uppercase text-[color:var(--nx-muted)]">{{ $loc['kuerzel'] }}</span>
                                <span class="min-w-0 flex-1 truncate text-sm font-medium text-[color:var(--nx-text)]">{{ $loc['name'] }}</span>
                                <span class="shrink-0 whitespace-nowrap text-xs tabular-nums text-[color:var(--nx-faint)]">{{ number_format($loc['pax_max'], 0, ',', '.') }} PAX</span>
                            </a>
                        @empty
                            <x-nx-empty icon="heroicon-o-map-pin">Noch keine Kapazitäten gepflegt</x-nx-empty>
                        @endforelse
                    </div>
                </x-nx-card>
            </div>
        </div>
    </x-ui-page-container>
</x-ui-page>

{{-- Modul-Navigation: derselbe Aufbau und dieselben nx-Tokens wie im Events-Modul. --}}
<div>
    <div x-show="!collapsed" class="p-3 text-sm italic text-[color:var(--nx-muted)] uppercase border-b border-[color:var(--nx-line)] mb-2">
        Locations
    </div>

    {{-- Aufgeklappt --}}
    <x-ui-sidebar-list label="Übersicht">
        <x-ui-sidebar-item :href="route('locations.dashboard')">
            @svg('heroicon-o-home', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Dashboard</span>
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    <x-ui-sidebar-list label="Stammdaten">
        <x-ui-sidebar-item :href="route('locations.manage')">
            @svg('heroicon-o-building-office', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Locations</span>
        </x-ui-sidebar-item>
        <x-ui-sidebar-item :href="route('locations.sites')">
            @svg('heroicon-o-building-library', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Sites</span>
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    <x-ui-sidebar-list label="Auswertung">
        <x-ui-sidebar-item :href="route('locations.occupancy')">
            @svg('heroicon-o-chart-bar', 'w-4 h-4 text-[color:var(--nx-muted)]')
            <span class="ml-2 text-sm">Auslastung</span>
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    {{-- Zugeklappt: nur Symbole --}}
    <div x-show="collapsed" class="px-2 py-2 border-b border-[color:var(--nx-line)]">
        <div class="flex flex-col gap-2">
            <a href="{{ route('locations.dashboard') }}" wire:navigate class="flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Dashboard">
                @svg('heroicon-o-home', 'w-5 h-5')
            </a>
            <a href="{{ route('locations.manage') }}" wire:navigate class="flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Locations">
                @svg('heroicon-o-building-office', 'w-5 h-5')
            </a>
            <a href="{{ route('locations.sites') }}" wire:navigate class="flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Sites">
                @svg('heroicon-o-building-library', 'w-5 h-5')
            </a>
            <a href="{{ route('locations.occupancy') }}" wire:navigate class="flex items-center justify-center p-2 rounded-md text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]" title="Auslastung">
                @svg('heroicon-o-chart-bar', 'w-5 h-5')
            </a>
        </div>
    </div>
</div>

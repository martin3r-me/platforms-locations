{{--
    Kachel: die Grundform aller Abschnitte im Modul - Kopfzeile mit
    Akzentbalken, Titel und Unterzeile, rechts optional eine Aktion,
    darunter der Inhalt. Dieselbe Form wie im Events-Modul (x-events::kachel), damit beide
    Module wie ein System aussehen.

    <x-locations::kachel title="Termine" subtitle="3 Tage">
        <x-slot name="action"><x-nx-button>+ Tag</x-nx-button></x-slot>
        …Inhalt…
    </x-locations::kachel>
--}}
@props([
    'title' => '',
    'subtitle' => null,
])

<x-nx-panel>
    <div class="flex items-center gap-3 border-b border-[color:var(--nx-line)] px-4 py-3">
        <span class="h-4 w-1 shrink-0 rounded-full bg-[color:var(--nx-accent)]"></span>
        <div class="min-w-0 flex-1">
            <h3 class="m-0 truncate text-[0.82rem] font-bold leading-tight text-[color:var(--nx-text)]">{{ $title }}</h3>
            @if($subtitle !== null && $subtitle !== '')
                <div class="mt-0.5 truncate text-xs text-[color:var(--nx-muted)]">{{ $subtitle }}</div>
            @endif
        </div>
        @isset($action)
            <div class="shrink-0">{{ $action }}</div>
        @endisset
    </div>
    {{ $slot }}
</x-nx-panel>

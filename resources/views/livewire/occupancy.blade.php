@php
    $months = ['Jan','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'];

    $periodOptions = [
        ['value' => 'week',  'label' => 'Woche'],
        ['value' => 'month', 'label' => 'Monat'],
        ['value' => 'year',  'label' => 'Jahr'],
        ['value' => 'all',   'label' => '3 Monate'],
    ];

    $siteOptions = $sites->map(fn ($s) => ['value' => $s->uuid, 'label' => $s->name])->values()->all();
    $activeSiteName = $activeSite
        ? optional($sites->firstWhere('uuid', $activeSite))->name
        : null;

    // Dieselbe Farbordnung wie Platform\Events\Support\StatusFarbe: nx-Tokens
    // als CSS-Werte, [kraeftig, flaeche]. Vertrag/Definitiv gruen, die Optionen
    // absteigend "unsicherer", Absage rot, Sperre neutral.
    $statusFarbe = [
        'Vertrag'    => ['var(--nx-success)',     'rgba(47,158,68,.12)'],
        'Definitiv'  => ['var(--nx-success)',     'rgba(47,158,68,.12)'],
        '1. Option'  => ['var(--nx-warning)',     'rgba(232,89,12,.12)'],
        '2. Option'  => ['var(--nx-tone-amber)',  'rgba(203,123,46,.12)'],
        '3. Option'  => ['var(--nx-tone-violet)', 'rgba(139,111,192,.12)'],
        'Abgesagt'   => ['var(--nx-danger)',      'rgba(224,49,49,.12)'],
        'Gesperrt'   => ['var(--nx-tone-slate)',  'var(--nx-bg)'],
    ];
    $statusUnbekannt = ['var(--nx-muted)', 'var(--nx-bg)'];

    $th = 'border-b border-[color:var(--nx-line)] px-3 py-2.5 text-left text-xs font-medium whitespace-nowrap text-[color:var(--nx-muted)]';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Auslastung" icon="heroicon-o-chart-bar" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Locations', 'href' => route('locations.dashboard'), 'icon' => 'map-pin'],
            ['label' => 'Auslastung'],
        ]">
            <span class="text-xs tabular-nums text-[color:var(--nx-muted)]">
                {{ \Carbon\Carbon::parse($periodStart)->format('d.m.Y') }}
                –
                {{ \Carbon\Carbon::parse($periodEnd)->format('d.m.Y') }}
            </span>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container>
        <div class="space-y-6">

            {{-- Filter-Panel: derselbe Aufbau wie ueber der Veranstaltungsliste --}}
            <x-nx-panel>
                <div class="flex flex-col gap-4">
                    <div class="flex items-center gap-3 flex-wrap">
                        <span class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-20 flex-shrink-0">
                            Zeitraum
                        </span>
                        <div class="flex flex-wrap items-center gap-1 rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-bg)] p-1">
                            @foreach ($periodOptions as $opt)
                                <button type="button" wire:click="$set('period','{{ $opt['value'] }}')"
                                    class="inline-flex h-7 items-center rounded-[6px] px-3 text-xs font-medium transition-colors
                                        {{ $period === $opt['value'] ? 'bg-[color:var(--nx-surface)] font-semibold text-[color:var(--nx-text)]' : 'bg-transparent text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]' }}">
                                    {{ $opt['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if($sites->isNotEmpty())
                        <div class="flex items-center gap-3 flex-wrap border-t border-[color:var(--nx-line)] pt-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-[color:var(--nx-muted)] w-20 flex-shrink-0">
                                Site
                            </span>
                            @include('locations::partials.auswahl', [
                                'model'   => 'activeSite',
                                'label'   => 'Alle Sites',
                                'options' => $siteOptions,
                                'aktiv'   => (string) $activeSite,
                                'suchbar' => count($siteOptions) > 8,
                            ])
                        </div>
                    @endif
                </div>
            </x-nx-panel>

            @if($locations->isEmpty())
                {{-- Leerer Zustand: keine Locations --}}
                <x-nx-panel>
                    <x-nx-empty icon="heroicon-o-building-office">
                        Keine Locations vorhanden – lege zuerst Locations an, damit eine Auslastung angezeigt werden kann.
                        <x-slot name="action">
                            <x-nx-button variant="primary" :href="route('locations.manage')" wire:navigate>
                                <span class="flex items-center gap-2">
                                    @svg('heroicon-o-plus', 'w-4 h-4')
                                    Locations verwalten
                                </span>
                            </x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                </x-nx-panel>
            @elseif(empty($byDate))
                {{-- Leerer Zustand: keine Buchungen im Zeitraum --}}
                <x-locations::kachel title="Belegungskalender"
                    :subtitle="'Buchungen pro Tag und Raum · ' . $periodLabel . ($activeSiteName ? ' · ' . $activeSiteName : '')">
                    <x-nx-empty icon="heroicon-o-calendar">
                        <span class="mx-auto block max-w-md">
                            Noch keine Buchungen – sie erscheinen hier automatisch, sobald das Events-Modul verbunden ist
                            und Raum-Reservierungen im gewählten Zeitraum existieren.
                        </span>
                        <x-slot name="action">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                @foreach($roomNames as $rn)
                                    <span class="rounded bg-[color:var(--nx-bg)] px-1.5 py-0.5 font-mono text-xs font-bold uppercase text-[color:var(--nx-muted)]">{{ $rn }}</span>
                                @endforeach
                            </div>
                        </x-slot>
                    </x-nx-empty>
                </x-locations::kachel>
            @else
                {{-- Belegungskalender --}}
                <x-locations::kachel title="Belegungskalender"
                    :subtitle="'Buchungen pro Tag und Raum · ' . $periodLabel . ($activeSiteName ? ' · ' . $activeSiteName : '')">
                    {{-- Legende: dieselben Status-Pillen wie im Events-Modul --}}
                    <div class="flex flex-wrap items-center gap-1.5 border-b border-[color:var(--nx-line)] px-4 py-2">
                        <span class="mr-1 text-xs text-[color:var(--nx-faint)]">Status</span>
                        @foreach($statusFarbe as $label => $sf)
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                  style="background: {{ $sf[1] }}; color: {{ $sf[0] }}">{{ $label }}</span>
                        @endforeach
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-xs" style="min-width: {{ 110 + count($roomNames) * 130 }}px;">
                            <thead>
                                <tr>
                                    <th class="{{ $th }} sticky left-0 z-10 bg-[color:var(--nx-surface)]">Datum</th>
                                    @foreach($roomNames as $rn)
                                        @php $vr = $locations->firstWhere('kuerzel', $rn); @endphp
                                        <th class="{{ $th }} font-mono uppercase" title="{{ $vr->name ?? $rn }}">{{ $rn }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php $today = now()->toDateString(); @endphp
                                @foreach($byDate as $date => $rooms)
                                    @php
                                        $dt      = \Carbon\Carbon::parse($date);
                                        $isToday = $date === $today;
                                        $isPast  = $date < $today;
                                    @endphp
                                    <tr class="border-b border-[color:var(--nx-line)] last:border-0 {{ $isPast ? 'opacity-60' : '' }}">
                                        <td class="sticky left-0 z-[1] bg-[color:var(--nx-surface)] px-3 py-2 align-top">
                                            <div class="relative flex flex-col gap-0.5 {{ $isToday ? 'pl-2.5' : '' }}">
                                                @if($isToday)
                                                    {{-- Heute: derselbe Akzentbalken wie im Kachelkopf --}}
                                                    <span class="absolute inset-y-0 left-0 w-1 rounded-full bg-[color:var(--nx-accent)]" title="Heute"></span>
                                                @endif
                                                <span class="text-xs tabular-nums {{ $isToday ? 'font-bold' : 'font-semibold' }} text-[color:var(--nx-text)]">{{ $dt->format('d') }}.</span>
                                                <span class="whitespace-nowrap text-xs text-[color:var(--nx-faint)]">{{ $months[$dt->month - 1] }} {{ $dt->year }}</span>
                                            </div>
                                        </td>
                                        @foreach($roomNames as $rn)
                                            <td class="px-2 py-2 align-top">
                                                @if(isset($rooms[$rn]))
                                                    <div class="flex flex-col gap-1">
                                                        @foreach($rooms[$rn] as $booking)
                                                            @php $sf = $statusFarbe[$booking->optionsrang ?? ''] ?? $statusUnbekannt; @endphp
                                                            <div class="rounded-[6px] px-2 py-1.5" style="background: {{ $sf[1] }}">
                                                                <p class="m-0 truncate text-xs font-semibold text-[color:var(--nx-text)]">{{ $booking->title ?? '—' }}</p>
                                                                @if(!empty($booking->optionsrang))
                                                                    <span class="text-xs font-medium" style="color: {{ $sf[0] }}">{{ $booking->optionsrang }}</span>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="h-8 rounded-[6px] bg-[color:var(--nx-hover)] opacity-40"></div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-locations::kachel>

                {{-- Auslastung pro Location --}}
                @if(!empty($utilization))
                    <x-locations::kachel title="Auslastung pro Location"
                        :subtitle="'Belegte Tage im gewählten Zeitraum (' . $periodLabel . ')'">
                        <x-nx-table>
                            <x-nx-table-header>
                                <x-nx-table-header-cell>Location</x-nx-table-header-cell>
                                <x-nx-table-header-cell align="right">Belegt</x-nx-table-header-cell>
                                <x-nx-table-header-cell align="right">Optionen</x-nx-table-header-cell>
                                <x-nx-table-header-cell align="right">Gesperrt</x-nx-table-header-cell>
                                <x-nx-table-header-cell class="w-56">Quote</x-nx-table-header-cell>
                            </x-nx-table-header>
                            <x-nx-table-body>
                                @foreach($utilization as $u)
                                    <x-nx-table-row wire:key="util-{{ $u['kuerzel'] }}">
                                        <x-nx-table-cell>
                                            <span class="rounded bg-[color:var(--nx-bg)] px-1.5 py-0.5 font-mono text-xs font-bold uppercase text-[color:var(--nx-muted)]">{{ $u['kuerzel'] }}</span>
                                            <span class="ml-1.5 text-xs text-[color:var(--nx-text)]">{{ $u['name'] }}</span>
                                        </x-nx-table-cell>
                                        <x-nx-table-cell align="right">
                                            <span class="text-xs font-semibold tabular-nums text-[color:var(--nx-text)]">{{ $u['belegt'] }}</span><span class="text-xs tabular-nums text-[color:var(--nx-faint)]">/{{ $u['total_days'] }}</span>
                                        </x-nx-table-cell>
                                        <x-nx-table-cell align="right">
                                            <span class="text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $u['optionen'] }}</span>
                                        </x-nx-table-cell>
                                        <x-nx-table-cell align="right">
                                            <span class="text-xs tabular-nums text-[color:var(--nx-muted)]">{{ $u['gesperrt'] }}</span>
                                        </x-nx-table-cell>
                                        <x-nx-table-cell>
                                            <div class="flex items-center gap-2">
                                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[color:var(--nx-bg)]">
                                                    <div class="h-full rounded-full bg-[color:var(--nx-accent)]" style="width: {{ min(100, $u['quote']) }}%;"></div>
                                                </div>
                                                <span class="w-12 text-right text-xs font-semibold tabular-nums text-[color:var(--nx-text)]">{{ number_format($u['quote'], 1, ',', '.') }}%</span>
                                            </div>
                                        </x-nx-table-cell>
                                    </x-nx-table-row>
                                @endforeach
                            </x-nx-table-body>
                        </x-nx-table>
                        <p class="m-0 border-t border-[color:var(--nx-line)] px-3 py-2 text-xs text-[color:var(--nx-faint)]">Quote = Tage mit Definitiv-/Vertrags-Buchung geteilt durch Tage im Zeitraum. Options- und Sperrtage zählen nicht in die Quote.</p>
                    </x-locations::kachel>
                @endif
            @endif
        </div>
    </x-ui-page-container>
</x-ui-page>

{{--
    Auswahl: aufklappen, tippen, waehlen - statt eines nativen <select>.

    Ein <select> oeffnet das Fenster des Betriebssystems: andere Schrift,
    andere Farben, anderer Rahmen. Mitten in einer Tabelle sieht das aus wie
    ein Fremdkoerper. Dieses Panel gehoert zur Seite - dieselbe Flaeche,
    dieselbe Hairline, derselbe Schatten wie die Picker im Modul.

    Uebernommen aus dem Events-Modul (events::partials.auswahl) - bewusst
    dieselbe Form, damit sich beide Module wie ein System anfuehlen.

    @param string $model    Livewire-Property, die gesetzt wird
    @param string $label    Beschriftung, solange nichts gewaehlt ist
    @param array  $options  Werte: entweder Strings oder ['value' => …, 'label' => …]
    @param string $aktiv    aktuell gewaehlter Wert
    @param bool   $suchbar  Suchfeld ueber der Liste (ab ~8 Eintraegen sinnvoll)
    @param bool   $kompakt  Form fuer Tabellenzellen: rahmenlos bis zum Hovern
    @param bool   $leerbar  Erste Zeile hebt die Auswahl wieder auf
    @param bool   $voll     Knopf fuellt die Spalte, statt sich auf den Text zu ziehen
    @param bool   $klein    Niedriger Knopf (28px) - fuer die Kopfzeile neben den Chips
    @param string $breite   Breite des Panels (Tailwind-Klasse)
    @param bool   $freitext Eigener Wert erlaubt: was im Suchfeld steht und nicht in
                            der Liste ist, laesst sich uebernehmen (Klick oder Enter)
--}}
@props([
    'model' => '',
    'label' => '',
    'options' => [],
    'aktiv' => '',
    'suchbar' => false,
    'kompakt' => false,
    'leerbar' => true,
    'voll' => false,
    'klein' => false,
    'breite' => 'w-64',
    'stil' => null,      // Inline-Farbe fuer den Knopf (z.B. Status-Pille)
    'aktion' => null,    // Livewire-Methode statt $wire.set (bekommt den Wert)
    'freitext' => false,
])

@php
    // Beide Schreibweisen zulassen: Liste von Strings oder von Paaren.
    $eintraege = collect($options)
        ->map(function ($o) {
            if (is_array($o)) {
                return ['value' => (string) ($o['value'] ?? ''), 'label' => (string) ($o['label'] ?? $o['value'] ?? '')];
            }
            return ['value' => (string) $o, 'label' => (string) $o];
        })
        ->filter(fn ($o) => $o['value'] !== '' || $o['label'] !== '')
        ->values();

    $gewaehlt = $eintraege->firstWhere('value', (string) $aktiv);
    $anzeige  = $gewaehlt['label'] ?? ($aktiv !== '' ? (string) $aktiv : $label);
    $gesetzt  = (string) $aktiv !== '';

    $knopf = $kompakt
        ? 'flex w-full items-center gap-1 rounded-[6px] border border-transparent px-2.5 py-1.5 text-left text-xs transition-colors hover:border-[color:var(--nx-line-strong)] focus:outline-none focus:border-[color:var(--nx-accent)] '
            . ($gesetzt ? 'text-[color:var(--nx-text)]' : 'text-[color:var(--nx-faint)]')
        : ($voll ? 'flex w-full justify-between ' : 'inline-flex ')
            . ($klein ? 'h-7 px-2.5 ' : 'h-9 px-3 ')
            . 'items-center gap-1.5 rounded-md border bg-[color:var(--nx-surface)] text-xs transition-colors '
            . ($gesetzt
                ? 'border-[color:var(--nx-accent)] font-semibold text-[color:var(--nx-text)]'
                : 'border-[color:var(--nx-line-strong)] text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]');
@endphp

<div x-data="{
        offen: false,
        suche: '',
        oben: 0, links: 0, mindestbreite: 0,
        auf() {
            // Das Panel haengt frei im Fenster, nicht im Tabellen-Container:
            // Der scrollt waagerecht (overflow-x-auto) und schnitt die Liste
            // nach zwei Eintraegen ab.
            const r = this.$refs.knopf.getBoundingClientRect();
            const hoehe = 300;               // max-h-64 plus Suchfeld und Rahmen
            const platzUnten = window.innerHeight - r.bottom;

            // Nach oben aufklappen, wenn unten kein Platz mehr ist - sonst
            // haengt die Liste unter dem Fensterrand.
            this.oben = platzUnten < hoehe && r.top > platzUnten
                ? Math.max(8, r.top - hoehe - 4)
                : r.bottom + 4;
            this.links = Math.min(r.left, window.innerWidth - 272);
            this.mindestbreite = r.width;
            this.offen = true;
        },
        passt(text) {
            if (! this.suche) return true;
            return text.toLowerCase().includes(this.suche.toLowerCase());
        },
        schliessen() { this.offen = false; this.suche = ''; },
        // Freitext: eigener Wert, sofern er nicht schon in der Liste steht
        bekannt: @js($eintraege->pluck('label')->map(fn ($l) => mb_strtolower($l))->all()),
        eigener() {
            const t = this.suche.trim();
            return t !== '' && ! this.bekannt.includes(t.toLowerCase()) ? t : '';
        },
     }"
     x-on:keydown.escape.window="schliessen()"
     x-on:click.outside="schliessen()"
     x-on:scroll.window="offen && schliessen()"
     class="relative">

    <button type="button" x-ref="knopf" x-on:click="offen ? schliessen() : auf()" class="{{ $knopf }}" @if($stil) style="{{ $stil }}" @endif>
        <span class="{{ $kompakt || $voll ? 'flex-1 truncate text-left' : 'max-w-[12rem] truncate' }}">{{ $anzeige }}</span>
        @if ($gesetzt && $leerbar && ! $kompakt)
            {{-- Das X nimmt nur diese Auswahl zurueck, ohne das Panel zu oeffnen --}}
            <span role="button" tabindex="0" title="Auswahl aufheben"
                  x-on:click.stop="$wire.set('{{ $model }}', '')"
                  class="-mr-1 ml-0.5 rounded p-0.5 text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)] hover:text-[color:var(--nx-text)]">
                @svg('heroicon-o-x-mark', 'w-3.5 h-3.5')
            </span>
        @else
            @svg('heroicon-o-chevron-down', 'w-3.5 h-3.5 shrink-0 text-[color:var(--nx-faint)]')
        @endif
    </button>

    <div x-show="offen" x-cloak x-transition.opacity.duration.100ms
         {{-- position MUSS in die gebundene Zeichenkette: Alpine schreibt bei
              :style die komplette style-Eigenschaft neu und loescht ein
              danebenstehendes style="position: fixed". Ohne Position steht das
              Panel wieder im Textfluss und schiebt die Karte darunter auf. --}}
         :style="`position: fixed; top:${oben}px; left:${links}px; min-width:${mindestbreite}px`"
         class="z-50 {{ $breite }} overflow-hidden rounded-[8px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] shadow-[var(--nx-shadow-pop)]">

        @if ($suchbar || $freitext)
            <div class="border-b border-[color:var(--nx-line)] p-2">
                <input type="text" x-model="suche" placeholder="{{ $freitext ? 'Suchen oder neu eingeben …' : 'Suchen …' }}"
                       {{-- Enter immer abfangen: die Auswahl steht hier auch in Formularen
                            (Location-Detail), und ein Enter im Suchfeld wuerde sonst speichern. --}}
                       @if ($freitext) x-on:keydown.enter.prevent="eigener() && ($wire.set('{{ $model }}', eigener()), schliessen())" @else x-on:keydown.enter.prevent @endif
                       class="h-8 w-full rounded-md border border-[color:var(--nx-line-strong)] bg-[color:var(--nx-surface)] px-2.5 text-xs focus:outline-none focus:ring-1 focus:ring-[color:var(--nx-accent)]">
            </div>
        @endif

        <div class="max-h-64 overflow-y-auto py-1">
            @if ($leerbar)
                <button type="button" x-on:click="$wire.set('{{ $model }}', ''); schliessen()"
                    class="flex w-full items-center px-3 py-1.5 text-left text-xs transition-colors hover:bg-[color:var(--nx-hover)]
                           {{ ! $gesetzt ? 'font-semibold text-[color:var(--nx-text)]' : 'text-[color:var(--nx-muted)]' }}">
                    {{ $label }}
                </button>
            @endif

            @foreach ($eintraege as $e)
                <button type="button"
                    x-show="passt(@js($e['label']))"
                    x-on:click="{{ $aktion ? '$wire.' . $aktion . '(' : '$wire.set(\'' . $model . '\', ' }}@js($e['value'])); schliessen()"
                    class="flex w-full items-center px-3 py-1.5 text-left text-xs transition-colors hover:bg-[color:var(--nx-hover)]
                           {{ (string) $aktiv === $e['value'] ? 'font-semibold text-[color:var(--nx-text)]' : 'text-[color:var(--nx-text)]' }}">
                    <span class="truncate">{{ $e['label'] }}</span>
                </button>
            @endforeach

            @if ($freitext)
                {{-- Eigener Wert: erscheint, sobald das Suchfeld etwas enthaelt, das nicht in der Liste steht --}}
                <button type="button" x-show="eigener()" x-cloak
                    x-on:click="$wire.set('{{ $model }}', eigener()); schliessen()"
                    class="flex w-full items-center gap-1.5 border-t border-[color:var(--nx-line)] px-3 py-1.5 text-left text-xs text-[color:var(--nx-accent)] transition-colors hover:bg-[color:var(--nx-hover)]">
                    @svg('heroicon-o-plus', 'w-3.5 h-3.5 shrink-0')
                    <span class="truncate">„<span x-text="eigener()"></span>“ übernehmen</span>
                </button>
            @endif

            @if ($eintraege->isEmpty() && ! $freitext)
                <p class="m-0 px-3 py-2 text-sm text-[color:var(--nx-muted)]">Nichts zur Auswahl.</p>
            @endif
        </div>
    </div>
</div>

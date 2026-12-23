@php($pruefen = array_filter($aenderungen, fn (array $a): bool => ! $a['zur_kenntnis']))
@php($kenntnis = array_filter($aenderungen, fn (array $a): bool => $a['zur_kenntnis']))
Guten Tag

Übergeordnetes Recht hat geändert. Das betrifft {!! $organisation !!}.
@if ($pruefen !== [])

BITTE PRÜFEN
@foreach ($pruefen as $a)

- {!! $a['erlass'] !!}, Fassung vom {!! $a['datum'] !!}
  Geändert: {!! implode(', ', $a['stellen']) !!}
  Darauf stützen sich: {!! implode('; ', $a['dokumente']) !!}
@endforeach
@endif
@if ($kenntnis !== [])

ZUR KENNTNIS
@foreach ($kenntnis as $a)

- {!! $a['erlass'] !!}, Fassung vom {!! $a['datum'] !!}
  {{ $a['anzahl'] === 1 ? 'Ein Dokument stützt' : $a['anzahl'].' Dokumente stützen' }} sich auf diesen Erlass, aber nicht auf die geänderten Stellen.
@endforeach
@endif

Die geänderten Stellen und Ihre Prüfliste: {{ route('aenderungen', ['org' => $schluessel]) }}

Wer diese Mitteilung erhält, stellt die Redaktion auf derselben Seite ein. Die Zuordnung ist maschinell erstellt und ersetzt keine rechtliche Prüfung.

Freundliche Grüsse
EduKSX-Codex

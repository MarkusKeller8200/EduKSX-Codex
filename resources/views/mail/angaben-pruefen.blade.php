@php($bis = \Carbon\CarbonImmutable::parse($kampagne->ends_on)->format('d.m.Y'))
Guten Tag

@if ($pin === null)
Der EduKSX-Codex zeigt die Rechtssammlungen und die öffentlichen Angaben der Zürcher Schulträger: Verwaltung, Kontakt, Schulanlagen und Mitgliedgemeinden. Bitte prüfen Sie, ob die Angaben zu {!! $traeger !!} stimmen.

1. Diese Adresse öffnen: {{ route('angaben') }}
2. Den PIN eingeben. Er kommt gleich mit einer zweiten E-Mail.
3. Die Angaben bestätigen oder korrigieren.

Das geht bis am {{ $bis }}. Ein Konto brauchen Sie nicht.
@else
Ihr PIN für {!! $traeger !!}: {{ $pin }}

Er gilt bis am {{ $bis }} und ist verbraucht, sobald Sie die Angaben eingereicht haben. Die Adresse steht in der ersten E-Mail.
@endif

Freundliche Grüsse
EduKSX-Codex

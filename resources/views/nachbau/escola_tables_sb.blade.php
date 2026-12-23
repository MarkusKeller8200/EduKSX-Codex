<div class="top"><div class="holder">Sekundarschule Bülach · Schule Hinterbirch · Schule Mettmenriet</div></div>
<header id="header"><div class="holder">@include('nachbau._logo')
<nav><a href="#">Schule Hinterbirch</a><a href="#">Schule Mettmenriet</a><a href="#">Schulpflege</a><a class="on" href="#">Schulverwaltung</a></nav></div></header>
<div class="band"><div class="holder"><h1>Systematische Rechtssammlung</h1></div></div>
<div class="holder cw"><nav class="sub"><a href="#">Kontakt</a><a href="#">Team</a><a href="#">Formulare</a><a class="on" href="#">Systematische Rechtssammlung</a></nav>
<main>
@if ($iframe)
    @include('nachbau._einbettung')
@else
    <p>Das Gemeindegesetz vom 20. April 2015 verpflichtet alle Gemeinden, ihr Recht in einer systematisch aufgebauten Rechtssammlung zu veröffentlichen. In der systematischen Rechtssammlung der Sekundarschule Bülach finden sich sämtliche aktuell gültigen rechtssetzenden Verordnungen und Reglemente der Schulbehörde.</p>
    @foreach ($o['sections'] as $s) @include('nachbau._tabelle') @endforeach
    <p><a href="https://www.bws-buelach.ch/agenda/infos/reglemente.html" target="_blank" rel="noopener">Link zu BWS Bülach / Reglemente</a></p>
@endif
</main></div>
<footer id="footer"><div class="holder">{{ $o['name'] }} · Nachbau des Layouts für EduKSX-Codex</div></footer>

<header id="header"><div class="holder">@include('nachbau._logo')
<nav class="menu"><a href="#">Schule</a><a href="#">Organisation</a><a href="#">Information</a><a href="#">Angebote</a><a class="on" href="#">Download</a><a href="#">Services</a></nav></div></header>
<div class="hero"></div>
<div class="cw"><nav class="sub"><a href="#">Links</a><a href="#">Dokumente</a><a href="#">Konzepte und Merkblätter</a><a href="#">Ferienplan</a><a href="#">Stundenpläne</a><a class="on" href="#">Systematische Rechtssammlung</a></nav>
<main><div class="crumbs">Home › Download › <b>Systematische Rechtssammlung</b></div><h1 class="pt">Systematische Rechtssammlung</h1>
@if ($iframe)
    @include('nachbau._einbettung')
@else
    @foreach ($o['sections'] as $s)
        <section class="folder-sitemap-section"><h1>{{ $s['titel'] }} <em>({{ $anzahl($s) }})</em></h1>
            <ul>@foreach ($s['dokumente'] as $d)<li class="doc">@include('nachbau._dok')</li>@endforeach</ul>
            @foreach ($s['kinder'] as $k) @include('nachbau._ordner', ['n' => $k, 'ebene' => 1]) @endforeach
            @if ($anzahl($s) === 0)<p class="empty">Keine Dokumente</p>@endif
        </section>
    @endforeach
@endif
</main></div>
<footer id="footer">{{ $o['name'] }} · Nachbau des Layouts für EduKSX-Codex</footer>

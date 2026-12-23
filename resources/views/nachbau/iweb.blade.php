<header class="hdr"><div class="wrap">@include('nachbau._logo')
<nav><a class="on" href="#">Wir für Sie</a><a href="#">Lebenslagen</a><a href="#">Politik &amp; Verwaltung</a><a href="#">Aktuelles</a><a href="#">Entdecken</a></nav></div></header>
<section class="mast"><div class="wrap"><div class="crumb"><a href="#">Home</a> › <a href="#">Wir für Sie</a> › Rechtssammlung</div><h1>Rechtssammlung</h1></div></section>
<main class="wrap grid"><aside>
<a href="#">Online Schalter</a><a href="#">Dienstleistungen A-Z</a><a href="#">Entsorgung</a><a href="#">Schutz / Sicherheit</a><a href="#">Mobilität</a>
<a class="on" href="#">Rechtssammlung</a><a href="#">Windkraftanlagen</a><a href="#">Deponiestandort Birchbüel</a></aside>
<div>
@if ($iframe)
    @include('nachbau._einbettung')
@else
    @foreach ($o['sections'] as $s)<h3>{{ $s['titel'] }}</h3>@endforeach
    <h2>Dokumente</h2>
    <div class="filter"><input id="q" type="search" placeholder="Filtern" aria-label="Filtern"></div>
    <table><thead><tr><th>Name</th><th>Download</th></tr></thead><tbody id="tb">
    @foreach ($o['sections'] as $s)
        @foreach ($s['dokumente'] as $d)
            <tr><th scope="row">@include('nachbau._dok') <span class="meta">({{ strtoupper($dateityp($d)) }}{{ ($d['groesse'] ?? '') !== '' ? ", {$d['groesse']}" : '' }})</span></th>
                <td>@include('nachbau._dok', ['klasse' => 'btn', 'text' => 'Download'])</td></tr>
        @endforeach
    @endforeach
    </tbody></table>
    <div class="pager"><span id="info"></span><span id="pg"></span></div>
@endif
</div></main>
<footer><div class="wrap">{{ $o['name'] }} · Nachbau des Layouts für EduKSX-Codex</div></footer>

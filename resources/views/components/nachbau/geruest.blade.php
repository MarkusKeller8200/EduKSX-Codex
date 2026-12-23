@props(['o', 'iframe', 'krumen', 'seitenmenue'])
{{-- Kopf, Titelband, Seitenmenü und Fusszeile für die Nachbauten ohne eigenen Rahmen; $krumen = Menüpfad --}}
<header class="hdr"><div class="wrap">@include('nachbau._logo')
    <nav>@foreach ($o['nav'] ?? [] as $n)<a href="#" class="{{ $n === $o['menu_pfad'][0] ? 'on' : '' }}">{{ $n }}</a>@endforeach</nav></div></header>
<section class="band"><div class="wrap"><div class="crumb">Home › {{ implode(' › ', $krumen) }}</div><h1>{{ end($krumen) ?: 'Rechtssammlung' }}</h1></div></section>
<main class="wrap grid">
    <aside>{{ $seitenmenue }}</aside>
    <div>
        @if ($iframe) @include('nachbau._einbettung') @else {{ $slot }} @endif
    </div>
</main>
<footer class="fuss"><div class="wrap">{{ $o['name'] }} · Nachbau des Layouts für EduKSX-Codex</div></footer>

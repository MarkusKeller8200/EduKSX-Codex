<div id="Top_bar"><div class="container">@include('nachbau._logo')
<nav id="menu"><a href="#">Home</a><a href="#">Organisation</a><a href="#">Schulisches Umfeld</a><a href="#">Information</a><a class="on" href="#">Schulgemeinde</a><a href="#">Kontakt</a></nav></div></div>
<div id="Subheader"><div class="container"><h1>Systematische Rechtssammlung</h1></div></div>
<main class="container">
@if ($iframe)
    @include('nachbau._einbettung')
@else
    @foreach ($o['sections'] as $s)
        <div class="sec"><h2>{{ $s['titel'] }}</h2><div class="items">
            @foreach ($s['dokumente'] as $d)<div class="item"><h4>{{ $d['titel'] }}</h4>@include('nachbau._dok', ['klasse' => 'button', 'text' => 'PDF'])</div>@endforeach
            @foreach ($s['kinder'] as $k)<div class="item"><h4>{{ $k['titel'] }}</h4>@foreach ($k['dokumente'] as $d) @include('nachbau._dok', ['klasse' => 'button']) @endforeach</div>@endforeach
        </div></div>
    @endforeach
@endif
</main>
<footer id="Footer"><div class="container">{{ $o['name'] }} · Nachbau des Layouts für EduKSX-Codex</div></footer>

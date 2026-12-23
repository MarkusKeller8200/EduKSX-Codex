<details class="fold l{{ $ebene }}" @if ($ebene === 1 && $anzahl($n) < 15) open @endif><summary><span class="ico">📁</span>{{ $n['titel'] }} <em>({{ $anzahl($n) }})</em></summary>
    <ul>@foreach ($n['dokumente'] as $d)<li class="doc">@include('nachbau._dok')</li>@endforeach</ul>
    @foreach ($n['kinder'] as $k) @include('nachbau._ordner', ['n' => $k, 'ebene' => $ebene + 1]) @endforeach
</details>

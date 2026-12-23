<x-nachbau.geruest :$o :$iframe :krumen="$o['menu_pfad']">
    <x-slot:seitenmenue>
        <a href="#">Gemeinderat</a><a href="#">Behörden / Kommissionen</a><a href="#">Gemeindeversammlungen</a><a href="#">Abstimmungen / Wahlen</a><a class="on" href="#">Gesetzessammlung</a>
    </x-slot:seitenmenue>
    <h2>Themenbereiche</h2>
    @foreach ($o['sections'] as $s)
        <details class="acc"><summary>{{ $s['titel'] }}</summary><div class="in">
            @forelse ($s['kinder'] as $k)
                <h3>{{ $k['titel'] }}</h3>
                <ul class="dl">@foreach ($k['dokumente'] as $d)<li>@include('nachbau._dok') <span>({{ $d['groesse'] ?? '' }})</span></li>@endforeach</ul>
            @empty
                <p>Keine Erlasse.</p>
            @endforelse
        </div></details>
    @endforeach
</x-nachbau.geruest>

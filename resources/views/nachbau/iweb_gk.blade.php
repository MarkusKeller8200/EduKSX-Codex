<x-nachbau.geruest :$o :$iframe :krumen="array_slice($o['menu_pfad'], 0, 2)">
    <x-slot:seitenmenue>
        @foreach ($o['sections'] as $i => $s)<a href="#sg{{ $i }}" data-sg="{{ $i }}" class="{{ $i === 0 ? 'on' : '' }}">{{ $s['titel'] }}</a>@endforeach
    </x-slot:seitenmenue>
    @foreach ($o['sections'] as $i => $s)
        <section class="sg" id="sg{{ $i }}" @if ($i > 0) hidden @endif>
            <h2>{{ $s['titel'] }}</h2>
            @include('nachbau._erlasse', ['dokumente' => $s['dokumente']])
            @foreach ($s['kinder'] as $k)
                <table class="erl kopf"><tbody><tr><td><b>{{ $k['titel'] }}</b></td><td class="dt"><b>Gültig seit</b></td></tr></tbody></table>
                @include('nachbau._erlasse', ['dokumente' => $k['dokumente']])
            @endforeach
            @if ($s['dokumente'] === [] && $s['kinder'] === [])<p>Keine Erlasse.</p>@endif
        </section>
    @endforeach
</x-nachbau.geruest>

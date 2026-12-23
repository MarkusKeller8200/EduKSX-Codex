<x-nachbau.geruest :$o :$iframe :krumen="$o['menu_pfad']">
    <x-slot:seitenmenue>@include('nachbau._menuepfad')</x-slot:seitenmenue>
    <p>Die systematische Rechtssammlung ist nach Sachgebieten geordnet.</p>
    <table class="dms"><thead><tr><th>Dateiname</th><th>Grösse</th><th>Format</th></tr></thead><tbody>
        @foreach ($o['sections'] as $s) @include('nachbau._ordnerzeile', ['n' => $s, 'ebene' => 1, 'id' => "f{$loop->index}", 'eltern' => '']) @endforeach
    </tbody></table>
</x-nachbau.geruest>

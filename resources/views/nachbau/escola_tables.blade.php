<x-nachbau.geruest :$o :$iframe :krumen="$o['menu_pfad']">
    <x-slot:seitenmenue>@include('nachbau._menuepfad')</x-slot:seitenmenue>
    @foreach ($o['sections'] as $s) @include('nachbau._tabelle') @endforeach
</x-nachbau.geruest>

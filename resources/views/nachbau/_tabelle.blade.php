<h3>{{ $s['titel'] }}</h3>
<table class="docs"><thead><tr><th>Name</th><th>Typ</th><th>Grösse</th><th>Datum</th></tr></thead><tbody>
@foreach ($s['dokumente'] as $d)<tr><td>@include('nachbau._dok')</td><td>{{ $dateityp($d) }}</td><td>{{ $d['groesse'] ?? '' }}</td><td>{{ $d['datum'] ?? '' }}</td></tr>@endforeach
</tbody></table>

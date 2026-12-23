<tr data-id="{{ $id }}" data-p="{{ $eltern }}" @if ($ebene > 1) hidden @endif>
    <td class="l{{ $ebene }}"><button type="button" class="tog" aria-expanded="false"><span class="ic">▸</span> 📁 <span class="vh">Ebene {{ $ebene }}: </span>{{ $n['titel'] }}</button></td><td></td><td></td>
</tr>
@foreach ($n['kinder'] as $k) @include('nachbau._ordnerzeile', ['n' => $k, 'ebene' => $ebene + 1, 'id' => "{$id}-{$loop->index}", 'eltern' => $id]) @endforeach
@foreach ($n['dokumente'] as $d)
    <tr data-p="{{ $id }}" hidden><td class="l{{ $ebene + 1 }}">📄 @include('nachbau._dok')</td><td>{{ $d['groesse'] ?? '' }}</td><td>{{ $dateityp($d) }}</td></tr>
@endforeach

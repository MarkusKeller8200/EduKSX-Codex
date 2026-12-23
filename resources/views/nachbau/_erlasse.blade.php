@if ($dokumente !== [])
<table class="erl"><tbody>
@foreach ($dokumente as $d)<tr><td class="nr">@include('nachbau._dok', ['text' => $d['nummer'] ?? ''])</td><td>@include('nachbau._dok', ['text' => $d['titel']])</td><td class="dt">@include('nachbau._dok', ['text' => $d['datum'] ?? ''])</td></tr>@endforeach
</tbody></table>
@endif

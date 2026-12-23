@php($text = $text ?? $d['titel'])
@if ($d['url'] ?? null)<a class="{{ $klasse ?? '' }}" href="{{ $d['url'] }}" target="_blank" rel="noopener">{{ $text }}</a>@else<span class="dl-empty">{{ $text }} (kein Link)</span>@endif

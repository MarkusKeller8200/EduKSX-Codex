<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Rechtssammlung – {{ $name }}</title>
    <style nonce="{{ Vite::cspNonce() }}">body { margin: 0; font: 15px/1.5 system-ui, sans-serif; color: #1d1d1d; }</style>
    <script nonce="{{ Vite::cspNonce() }}" src="{{ route('einbettung.baustein', absolute: false) }}" defer></script>
    <script nonce="{{ Vite::cspNonce() }}" src="{{ route('einbettung.rahmen', absolute: false) }}" defer></script>
</head>
<body>
    <main>
        <eduksx-codex gemeinde="{{ $schluessel }}" @foreach ($angaben as $n => $wert) {{ $n }}="{{ $wert }}" @endforeach></eduksx-codex>
        <noscript>Für die Rechtssammlung braucht es JavaScript. <a href="{{ route('organisation', ['org' => $schluessel]) }}" target="_blank" rel="noopener">Im EduKSX-Codex öffnen</a></noscript>
    </main>
</body>
</html>

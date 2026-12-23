{{-- Eigenständig, ohne Vite, Datenbank und Sitzung; Stil als Datei, weil die Nonce im Fehlerfall fehlen kann (#53) --}}
@php
    [$titel, $text] = \App\Support\Fehlerseite::text($exception->getStatusCode());
@endphp
<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titel }} – EduKSX-Codex</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/fehler.css">
</head>
<body>
<main>
    <p class="klein">Fehler {{ $exception->getStatusCode() }}</p>
    <h1>{{ $titel }}</h1>
    <p>{{ $text }}</p>
    <p><a href="/" target="_top">Zur Startseite</a></p>
    <p class="klein">Fehlernummer: <code>{{ \EduKSX\Core\RequestId::forRequest(request()) }}</code><br>Bitte bei einer Rückfrage angeben.</p>
</main>
</body>
</html>

<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Bestätigen – EduKSX-Codex</title>
    @vite(['resources/css/codex.css'])
</head>
<body>
    <main id="inhalt" class="schmal">
        <h1>Bitte bestätigen</h1>
        <p>Für diesen Schritt braucht es einen aktuellen Code aus der Authenticator-App. Die Bestätigung gilt {{ $minutes }} Minuten. Danach den Schritt nochmals auslösen.</p>
        <form method="post" action="{{ $action }}">
            @csrf
            <label class="feld" for="code">Code
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus @error('code') aria-invalid="true" aria-describedby="code-fehler" @enderror>
            </label>
            @error('code')<p id="code-fehler" class="fehlertext" role="alert">{{ $message }}</p>@enderror
            <p class="aktionen"><button type="submit" class="btn primaer">Bestätigen</button> <a class="btn" href="/admin">Abbrechen</a></p>
        </form>
    </main>
</body>
</html>

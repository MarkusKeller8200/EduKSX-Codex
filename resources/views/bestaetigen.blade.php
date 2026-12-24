<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Bestätigen – EduKSX-Codex</title>
    @vite(['resources/css/app.css'])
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
            <p class="mt-4 flex gap-2"><button type="submit" class="inline-flex h-9 items-center justify-center rounded-md px-4 text-sm font-medium cursor-pointer bg-primary text-primary-foreground shadow-xs">Bestätigen</button> <a class="inline-flex h-9 items-center justify-center rounded-md px-4 text-sm font-medium border border-input bg-background text-foreground no-underline shadow-xs hover:bg-accent" href="/admin">Abbrechen</a></p>
        </form>
    </main>
</body>
</html>

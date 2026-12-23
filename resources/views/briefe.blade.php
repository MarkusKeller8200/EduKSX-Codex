<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <title>Briefe mit PIN – EduKSX-Codex</title>
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        body { font: 11pt/1.5 Inter, Arial, sans-serif; color: #111; margin: 2cm; }
        .brief { break-after: page; padding-top: 2.5cm; max-width: 16cm; }
        .adresse { min-height: 3.5cm; }
        .pin { font: 700 18pt/1.4 ui-monospace, monospace; }
        .hinweis { border: 1px solid #b45309; background: #fffbeb; padding: .8rem 1rem; }
        @media print { .hinweis { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <p class="hinweis"><strong>Bitte jetzt drucken.</strong> Diese PIN werden nirgends gespeichert und nur dieses eine Mal gezeigt. Die Seite bitte nicht neu laden, sonst werden neue PIN ausgestellt.</p>
    @forelse ($briefe as $brief)
        <section class="brief">
            <p class="adresse">{{ $brief['name'] }}@foreach ($brief['adresse'] as $zeile)<br>{{ $zeile }}@endforeach</p>
            <h1>Angaben im EduKSX-Codex prüfen</h1>
            <p>Guten Tag</p>
            <p>Der EduKSX-Codex zeigt die Rechtssammlungen und die öffentlichen Angaben der Zürcher Schulträger: Verwaltung, Kontakt, Schulanlagen und Mitgliedgemeinden. Bitte prüfen Sie, ob die Angaben zu {{ $brief['name'] }} stimmen.</p>
            <p>Adresse: {{ route('angaben') }}</p>
            <p>Ihr PIN: <span class="pin">{{ $brief['pin'] }}</span></p>
            <p>Der PIN gilt bis am {{ $bis }} und ist verbraucht, sobald Sie die Angaben bestätigt oder korrigiert haben. Ein Konto brauchen Sie nicht.</p>
            <p>Freundliche Grüsse<br>EduKSX-Codex</p>
        </section>
    @empty
        <p>Es gibt keine weiteren Einladungen für den Briefversand.</p>
    @endforelse
</body>
</html>

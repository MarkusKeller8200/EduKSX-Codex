<!DOCTYPE html>
<html lang="de-CH">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="EduKSX-Codex – systematische Rechtssammlungen der Gemeinden und Schulgemeinden im Kanton Zürich mit Rechtsgrundlagen, Normenhierarchien und Textfassungen.">

        {{-- Farbschema und Erscheinungsbild vor dem ersten Zeichnen; fester Text von colorSchemeInitScript() aus @eduksx/ui 0.18.0,
             bei jedem Update des Pakets vergleichen. Liest nur localStorage. --}}
        <script nonce="{{ Vite::cspNonce() }}">(function(){try{var s=localStorage.getItem('eduksx:farbschema');if(s!=='light'&&s!=='dark')s='system';var d=s==='dark'||(s==='system'&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches);var r=document.documentElement;r.classList.toggle('dark',d);r.style.colorScheme=d?'dark':'light';if(localStorage.getItem('eduksx:kontrast')==='an')r.setAttribute('data-kontrast','an');var t=localStorage.getItem('eduksx:theme');if(t==='eduksx')r.removeAttribute('data-theme');else if(t&&/^[a-z0-9-]{1,40}$/.test(t))r.setAttribute('data-theme',t);var f=localStorage.getItem('eduksx:stil');if(f==='klassisch')r.removeAttribute('data-stil');else if(f==='campus'||f==='buehne'||f==='clay')r.setAttribute('data-stil',f);var y=localStorage.getItem('eduksx:modul-symbole');if(y==='campus-3d')y='campus-2d';if(y==='stil')r.removeAttribute('data-symbole');else if(y==='klar'||y==='campus-2d'||y==='buehne-flach'||y==='clay')r.setAttribute('data-symbole',y);var k=localStorage.getItem('eduksx:dichte');if(k==='normal')r.removeAttribute('data-dichte');else if(k==='kompakt'||k==='komfortabel')r.setAttribute('data-dichte',k);if(localStorage.getItem('eduksx:bewegung')==='aus')r.setAttribute('data-bewegung','aus');if(localStorage.getItem('eduksx:transparenz')==='aus')r.setAttribute('data-transparenz','aus');}catch(e){}})();</script>
        <style nonce="{{ Vite::cspNonce() }}">html { background-color: #ffffff; } html.dark { background-color: #151b24; }</style>

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">


        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'EduKSX-Codex') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        <noscript><p style="padding:1rem">Für EduKSX-Codex muss JavaScript eingeschaltet sein. Die Daten stehen auch über die <a href="/api/docs">Schnittstelle</a> bereit.</p></noscript>
    </body>
</html>

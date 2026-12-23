{{-- Nachbau der Website einer Gemeinde: gleicher Aufbau wie die Originalseite, Logo durch Platzhalter ersetzt --}}
<!DOCTYPE html>
<html lang="de-CH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Rechtssammlung – {{ $o['name'] }} (Nachbau, EduKSX-Codex)</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style nonce="{{ Vite::cspNonce() }}">
@include('nachbau._basis-css')
@if ($geruest)
@include('nachbau._geruest-css')
@endif
@include("nachbau.{$art}-css")
    </style>
</head>
<body>
    <div class="cx-banner"><a href="/org/{{ $o['id'] }}" target="_top">← EduKSX-Codex</a> · {{ $iframe ? 'Nachbau mit eingebettetem EduKSX-Codex-Widget' : 'Nachbau des Seitenaufbaus' }}
        zu Analysezwecken, <strong>keine offizielle Seite</strong>. Original: <a href="{{ $o['rs_url'] }}" target="_blank" rel="noopener" title="{{ $o['rs_url'] }}">{{ $adresse }}</a> · Stand {{ $o['stand'] }}</div>
    @include("nachbau.{$art}")
    <script nonce="{{ Vite::cspNonce() }}">
@if ($iframe)
        window.addEventListener('message', (e) => {
            if (e.origin === location.origin && e.data?.cxHoehe) document.getElementById('cx-frame').style.height = `${e.data.cxHoehe + 20}px`;
        });
@else
        // Bedienelemente des Nachbaus: Seiten blättern, Sachgebiet wählen, Ordner aufklappen
        document.querySelectorAll('a[href="#"]').forEach((a) => a.addEventListener('click', (e) => e.preventDefault()));
        const suche = document.getElementById('q');
        if (suche) {
            const zeilen = [...document.querySelectorAll('#tb tr')], jeSeite = 20;
            let seite = 0;
            const zeichnen = () => {
                const treffer = zeilen.filter((r) => r.textContent.toLowerCase().includes(suche.value.toLowerCase()));
                const seiten = Math.max(1, Math.ceil(treffer.length / jeSeite));
                seite = Math.min(seite, seiten - 1);
                zeilen.forEach((r) => (r.hidden = true));
                treffer.slice(seite * jeSeite, (seite + 1) * jeSeite).forEach((r) => (r.hidden = false));
                document.getElementById('info').textContent = treffer.length
                    ? `${seite * jeSeite + 1} bis ${Math.min(treffer.length, (seite + 1) * jeSeite)} von ${treffer.length} Einträgen` : 'Keine Einträge';
                document.getElementById('pg').replaceChildren(...Array.from({ length: seiten }, (_, i) => {
                    const b = document.createElement('button');
                    b.textContent = i + 1;
                    b.className = i === seite ? 'on' : '';
                    b.onclick = () => { seite = i; zeichnen(); };
                    return b;
                }));
            };
            suche.oninput = () => { seite = 0; zeichnen(); };
            zeichnen();
        }
        document.querySelectorAll('aside a[data-sg]').forEach((a) => a.addEventListener('click', (e) => {
            e.preventDefault();
            document.querySelectorAll('aside a').forEach((x) => x.classList.toggle('on', x === a));
            document.querySelectorAll('section.sg').forEach((s) => (s.hidden = s.id !== `sg${a.dataset.sg}`));
        }));
        const setzen = (zeile, auf) => {
            const knopf = zeile.querySelector('.tog');
            knopf.setAttribute('aria-expanded', auf);
            knopf.querySelector('.ic').textContent = auf ? '▾' : '▸';
            document.querySelectorAll(`tr[data-p="${zeile.dataset.id}"]`).forEach((r) => {
                r.hidden = !auf;
                if (!auf && r.dataset.id) setzen(r, false);
            });
        };
        document.querySelectorAll('.tog').forEach((b) => b.addEventListener('click', () => setzen(b.closest('tr'), b.getAttribute('aria-expanded') !== 'true')));
@endif
    </script>
</body>
</html>

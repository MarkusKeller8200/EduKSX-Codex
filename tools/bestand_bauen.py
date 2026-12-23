#!/usr/bin/env python3
"""Bestandsdaten aus dem Prototyp übernehmen (#21).

Liest `prototypen/rechtssammlung` des Repositorys EduKSX-Prototyp und schreibt `database/bestand/`:

- `codex.json.gz`: Verzeichnis, Rechtssammlungen, Rechtsgrundlagen, Hierarchien, Pflichtkatalog, Standorte
- `inhalte.json.gz`: redaktionelle Inhalte im Importformat (Suchmuster, Belegstellen, Zuordnungen)
- `texte/<erlass>.json.gz`: Fassungen je Erlass; gleiche Absätze stehen nur einmal in `absaetze`
- `STAND.json`: Prüfsummen und Anzahl, zum Nachvollziehen der Übernahme

Die Ausgabe ist bei gleicher Eingabe bitgleich. Aufruf: python3 tools/bestand_bauen.py ../EduKSX-Prototyp
"""

from __future__ import annotations

import gzip
import hashlib
import json
import sys
from pathlib import Path

PROTOTYP_URL = "https://markuskeller8200.github.io/EduKSX-Prototyp/rechtssammlung/index.html#"
ZIEL = Path(__file__).resolve().parent.parent / "database" / "bestand"
TRENNER = "\n\n"


def eigene_adressen(wert):
    """Adressen des Prototyps durch Pfade der Anwendung ersetzen."""
    if isinstance(wert, dict):
        return {k: eigene_adressen(v) for k, v in wert.items()}
    if isinstance(wert, list):
        return [eigene_adressen(v) for v in wert]
    if isinstance(wert, str) and wert.startswith(PROTOTYP_URL):
        return wert[len(PROTOTYP_URL):] or "/"
    return wert


def schreiben(pfad: Path, daten) -> str:
    roh = json.dumps(daten, ensure_ascii=False, separators=(",", ":")).encode()
    pfad.parent.mkdir(parents=True, exist_ok=True)
    pfad.write_bytes(gzip.compress(roh, 9, mtime=0))
    return hashlib.sha256(roh).hexdigest()


def text_teilen(text: str) -> tuple[str, str]:
    """Kopf (--- … ---) und Text einer Fassung trennen."""
    if text.startswith("---\n"):
        ende = text.index("\n---\n", 4)
        return text[4:ende], text[ende + 5:]
    return "", text


def erlass_packen(ordner: Path) -> dict:
    pool: dict[str, int] = {}
    fassungen, unterschiede = {}, {}
    for datei in sorted(ordner.glob("*.md")):
        kopf, text = text_teilen(datei.read_text(encoding="utf-8"))
        index = [pool.setdefault(absatz, len(pool)) for absatz in text.split(TRENNER)]
        fassungen[datei.stem] = {"kopf": kopf, "absaetze": index}
        assert TRENNER.join(list(pool)[i] for i in index) == text
    for datei in sorted(ordner.glob("delta_*.json")):
        d = json.loads(datei.read_text(encoding="utf-8"))
        unterschiede[f"{d['alt']}_{d['neu']}"] = {"aenderungen": d["aenderungen"], "zusammenfassung": d["zusammenfassung"]}
    return {"absaetze": list(pool), "fassungen": fassungen, "unterschiede": unterschiede}


def main() -> int:
    if len(sys.argv) != 2:
        print(__doc__)
        return 2
    quelle = Path(sys.argv[1]) / "prototypen" / "rechtssammlung"
    roh = (quelle / "assets" / "daten.js").read_text(encoding="utf-8")
    daten = eigene_adressen(json.loads(roh[roh.index("{"): roh.rindex("}") + 1]))

    stand = {"stand": daten["stand"], "codex": schreiben(ZIEL / "codex.json.gz", daten), "inhalte": "", "texte": {}}
    inhalte = json.loads((quelle / "data" / "inhalte" / "codex-inhalte.json").read_text(encoding="utf-8"))
    stand["inhalte"] = schreiben(ZIEL / "inhalte.json.gz", inhalte)
    for ordner in sorted(p for p in (quelle / "texte").iterdir() if p.is_dir()):
        stand["texte"][ordner.name] = schreiben(ZIEL / "texte" / f"{ordner.name}.json.gz", erlass_packen(ordner))
    (ZIEL / "STAND.json").write_text(json.dumps(stand, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"{len(stand['texte'])} Erlasse mit Text, Stand {stand['stand']}")
    return 0


if __name__ == "__main__":
    sys.exit(main())

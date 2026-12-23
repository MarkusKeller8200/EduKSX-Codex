# Rollen und Rechte – codex

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: |
| `administration.access` | Administration: Konten, Dienstkonten, Protokoll, Betrieb | `codex:administration.admin` | privileged |  |  | ✓ | ✓ |
| `collection.read` | Rechtssammlung lesen (öffentlich) | `codex:collection.read` | normal | ✓ | ✓ | ✓ | ✓ |
| `content.edit` | Redaktion öffnen | `codex:content.write` | normal |  | ✓ | ✓ | ✓ |
| `publisher.edit` | Sammlung eines Herausgebers pflegen und publizieren | `codex:publisher.write` | normal |  | ✓ | ✓ | ✓ |
| `shared_content.edit` | Gemeinsame Inhalte pflegen und veröffentlichen (Konten ohne Zuteilung) | `codex:shared_content.write` | normal |  | ✓ | ✓ | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).

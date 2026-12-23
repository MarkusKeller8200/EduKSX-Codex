#!/bin/sh
# Startskript des Containers. Läuft bei jedem Start, auch nach jeder Aktualisierung.
set -e
cd /var/www/html

# storage/ ist ein Volume: Ordner sicherstellen
mkdir -p storage/app/private/erlasse storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs

# Geheimnisse aus Dateien: NAME_FILE=/pfad setzt NAME auf den Inhalt der Datei. Der Wert erscheint nie in der Ausgabe.
# Nur Namen der Anwendung: SSL_CERT_FILE oder COMPOSE_FILE meinen etwas anderes.
for name in $(env | sed -n -E 's/^((APP|DB|MAIL|CODEX|EDUKSX)_[A-Z0-9_]*)_FILE=.*/\1/p'); do
    file="$(printenv "${name}_FILE")"
    if [ -r "$file" ]; then
        value="$(cat "$file")"
        export "$name=$value"
    else
        echo "[codex] ${name}_FILE: Datei nicht lesbar, ${name} bleibt ungesetzt." >&2
    fi
done

# APP_KEY aus der Umgebung oder einmalig erzeugen und im Volume speichern
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s storage/app/.app_key ]; then
        (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/.app_key)
        echo "[codex] Neuer APP_KEY erzeugt (storage/app/.app_key)."
    fi
    APP_KEY="$(cat storage/app/.app_key)"
    export APP_KEY
fi

# Warten, bis PostgreSQL Verbindungen annimmt (höchstens 2 Minuten)
i=0
until php -r '
    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "127.0.0.1", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "codex");
    try { new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); } catch (Throwable $e) { exit(1); }
' 2> /dev/null; do
    i=$((i + 1))
    [ "$i" -lt 60 ] || { echo "[codex] PostgreSQL nicht erreichbar (${DB_HOST:-127.0.0.1}:${DB_PORT:-5432})." >&2; exit 1; }
    sleep 2
done

php artisan optimize --no-ansi
php artisan migrate --force --no-ansi
# nur bei leerer Datenbank; Änderungen der Redaktion bleiben unberührt
php artisan codex:bestand --no-interaction --no-ansi

chown -R www-data:www-data storage bootstrap/cache

# Erstes Konto einmalig anlegen:
#   docker compose exec app php artisan codex:konto adresse@schule.example "Vorname Name" --rolle=admin
exec "$@"

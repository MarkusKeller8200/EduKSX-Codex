<#
.SYNOPSIS
    EduKSX-Codex im lokalen Docker bauen und starten (Windows, PowerShell 5.1 oder neuer).

.DESCRIPTION
    .\codex.cmd                baut das Image aus diesem Verzeichnis, startet Codex und öffnet den Browser
    .\codex.cmd aktualisieren  holt zuerst den neuesten Stand von main, dann wie oben
    .\codex.cmd status         zeigt die laufenden Dienste
    .\codex.cmd protokoll      zeigt das Protokoll der Anwendung (beenden mit Ctrl+C)
    .\codex.cmd konto          legt ein Konto an, fragt nach E-Mail, Name und Rolle
    .\codex.cmd stopp          hält Codex an; die Daten bleiben

    Das Passwort der Datenbank steht in docker\.env. Fehlt die Datei, übernimmt das Skript sie aus dem Verzeichnis,
    aus dem Codex bisher gestartet wurde. Gibt es noch keine Daten, erzeugt es ein neues Passwort.
#>
param(
    [Parameter(Position = 0)]
    [ValidateSet('start', 'aktualisieren', 'status', 'protokoll', 'konto', 'stopp')]
    [string] $Aktion = 'start',

    # Browser nach dem Start nicht öffnen
    [switch] $OhneBrowser
)

# Docker schreibt den Fortschritt nach stderr; Windows PowerShell würde bei 'Stop' darauf abbrechen.
$ErrorActionPreference = 'Continue'

$composeFile = Join-Path $PSScriptRoot 'docker/compose.yaml'
$envFile = Join-Path $PSScriptRoot 'docker/.env'
$project = if ($env:COMPOSE_PROJECT_NAME) { $env:COMPOSE_PROJECT_NAME } else { 'codex' }

function Stop-WithMessage([string] $Text) {
    Write-Host $Text -ForegroundColor Red
    exit 1
}

function Invoke-Compose {
    # --env-file: sonst liest Compose auch eine .env der Entwicklung im Hauptverzeichnis
    & docker compose --project-name $project --env-file $envFile --file $composeFile @args
}

# Neuesten Stand von main holen; eigene Änderungen werden nie überschrieben
function Update-Source {
    if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
        Stop-WithMessage 'Git ist nicht installiert: https://git-scm.com/download/win'
    }
    $changes = @(& git -C $PSScriptRoot status --porcelain --untracked-files=no)
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage "Kein Git-Verzeichnis: $PSScriptRoot" }
    if ($changes.Count -gt 0) {
        Stop-WithMessage ("Es gibt eigene Änderungen, darum wurde nichts geholt:`n" + ($changes -join "`n"))
    }

    # Das Repository ist öffentlich: über https lesen, auch wenn als Quelle SSH eingetragen ist
    $source = (& git -C $PSScriptRoot remote get-url origin) -replace '^git@github\.com:', 'https://github.com/'
    & git -C $PSScriptRoot fetch $source '+refs/heads/main:refs/remotes/origin/main'
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Der neueste Stand liess sich nicht holen, siehe Meldung oben.' }
    & git -C $PSScriptRoot switch main
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Der Wechsel auf main ist gescheitert, siehe Meldung oben.' }
    & git -C $PSScriptRoot merge --ff-only refs/remotes/origin/main
    if ($LASTEXITCODE -ne 0) {
        Stop-WithMessage 'main enthält eigene Commits und liess sich nicht aktualisieren, siehe Meldung oben.'
    }
}

# Passwort bereitstellen: vorhandene Datei, bisheriges Verzeichnis oder neu
function Initialize-EnvFile {
    if (Test-Path -LiteralPath $envFile) { return }

    $containers = @(& docker ps --all --quiet --filter "label=com.docker.compose.project=$project")
    foreach ($container in $containers) {
        # Alle Labels lesen: Anführungszeichen im Format gehen unter Windows PowerShell 5.1 verloren
        $labels = (& docker inspect --format '{{ json .Config.Labels }}' $container) | ConvertFrom-Json
        $folder = $labels.'com.docker.compose.project.working_dir'
        $previous = if ($folder) { Join-Path $folder '.env' }
        if ($previous -and (Test-Path -LiteralPath $previous)) {
            Copy-Item -LiteralPath $previous -Destination $envFile
            Write-Host "Zugang zur Datenbank übernommen aus $previous"
            return
        }
    }

    $volume = "${project}_codex-datenbank"
    $volumes = @(& docker volume ls --quiet)
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Docker gibt keine Auskunft über die vorhandenen Daten.' }
    if ($containers.Count -gt 0 -or $volumes -contains $volume) {
        Stop-WithMessage ("Es gibt bereits Daten ($volume), aber kein Passwort dazu.`n" +
            "Bitte die bisherige Datei docker\.env nach $envFile kopieren und den Befehl wiederholen.")
    }

    $bytes = New-Object byte[] 24
    $random = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $random.GetBytes($bytes)
    $random.Dispose()
    $password = -join ($bytes | ForEach-Object { $_.ToString('x2') })
    [System.IO.File]::WriteAllText($envFile, "CODEX_DB_PASSWORD=$password`n")
    Write-Host "Neues Passwort für die Datenbank erzeugt: $envFile (aufbewahren, gehört nicht ins Repository)"
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Stop-WithMessage 'Docker ist nicht installiert: https://www.docker.com/products/docker-desktop/'
}
& docker version --format '{{ .Server.Version }}' | Out-Null
if ($LASTEXITCODE -ne 0) {
    Stop-WithMessage 'Docker läuft nicht. Bitte Docker Desktop starten und den Befehl wiederholen.'
}

if ($Aktion -eq 'aktualisieren') {
    Update-Source
    # Ab hier gilt das eben geholte Skript
    & $PSCommandPath start -OhneBrowser:$OhneBrowser
    exit $LASTEXITCODE
}

if ($Aktion -eq 'start') {
    Initialize-EnvFile
} elseif (-not (Test-Path -LiteralPath $envFile)) {
    Stop-WithMessage 'Codex ist in diesem Verzeichnis noch nicht eingerichtet. Bitte zuerst .\codex.cmd ausführen.'
}

switch ($Aktion) {
    'start' {
        # Zuerst bauen: Scheitert das, läuft der bisherige Stand weiter
        Write-Host 'Image bauen (beim ersten Mal einige Minuten) …'
        Invoke-Compose build
        if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Das Image liess sich nicht bauen, siehe Meldung oben.' }

        Write-Host 'Codex starten …'
        Invoke-Compose up --detach --wait
        if ($LASTEXITCODE -ne 0) {
            Stop-WithMessage 'Codex ist nicht gestartet. Mehr dazu: .\codex.cmd protokoll'
        }

        $address = "http://localhost:$((Invoke-Compose port app 80) -replace '^.*:', '')"
        Write-Host "Codex läuft: $address" -ForegroundColor Green
        Write-Host 'Noch kein Konto? .\codex.cmd konto'
        if (-not $OhneBrowser) { Start-Process $address }
    }
    'status' { Invoke-Compose ps --all }
    'protokoll' { Invoke-Compose logs --follow --tail 100 app zeitplan }
    'konto' {
        $email = Read-Host 'E-Mail'
        $name = Read-Host 'Vorname und Name'
        $role = Read-Host 'Rolle (Eingabetaste: admin)'
        if (-not $role) { $role = 'admin' }
        Invoke-Compose exec app php artisan codex:konto $email $name "--rolle=$role"
    }
    'stopp' { Invoke-Compose stop }
}

exit $LASTEXITCODE

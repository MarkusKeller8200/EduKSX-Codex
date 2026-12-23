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

    Codex lief früher in Docker als Gruppe «codex». Der erste Start kopiert deren Daten in die Gruppe «eduksx-codex»
    und entfernt die alten Container. Die alten Volumes bleiben unverändert als Sicherung stehen.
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
$project = if ($env:COMPOSE_PROJECT_NAME) { $env:COMPOSE_PROJECT_NAME } else { 'eduksx-codex' }

# Früherer Name der Gruppe. Mit eigenem Projektnamen (Proben) nur auf ausdrückliche Angabe, sonst träfe es das echte Codex.
$formerProject = if ($env:CODEX_BISHER) { $env:CODEX_BISHER } elseif ($project -eq 'eduksx-codex') { 'codex' }

function Stop-WithMessage([string] $Text) {
    Write-Host $Text -ForegroundColor Red
    exit 1
}

function Invoke-Compose {
    # --env-file: sonst liest Compose auch eine .env der Entwicklung im Hauptverzeichnis
    & docker compose --project-name $project --env-file $envFile --file $composeFile @args
}

function Get-ProjectContainer([string] $Name, [switch] $Running) {
    if (-not $Name) { return }
    $filter = @('--quiet', '--filter', "label=com.docker.compose.project=$Name")
    if (-not $Running) { $filter += '--all' }
    & docker ps @filter
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Docker gibt keine Auskunft über die Container.' }
}

function Get-VolumeName {
    & docker volume ls --quiet
    if ($LASTEXITCODE -ne 0) { Stop-WithMessage 'Docker gibt keine Auskunft über die vorhandenen Daten.' }
}

# Daten der früheren Gruppe einmalig in die neue kopieren und die alten Container ablösen.
# Die alten Volumes werden nur gelesen. Gelingt etwas nicht, läuft die frühere Gruppe weiter.
function Move-FormerProject {
    if (-not $formerProject) { return }

    # Das Hilfsvolume gibt es nur während des Kopierens: Steht es noch da, wurde der letzte Versuch abgebrochen
    $marker = "${project}_umzug"
    $volumes = @(Get-VolumeName)
    $interrupted = $volumes -contains $marker
    $containers = @(Get-ProjectContainer $formerProject)

    if ($volumes -contains "${project}_codex-datenbank" -and -not $interrupted) {
        if (@(Get-ProjectContainer $formerProject -Running).Count -gt 0) {
            Stop-WithMessage ("Daneben läuft noch die frühere Gruppe «$formerProject». Bitte in Docker Desktop anhalten " +
                'und den Befehl wiederholen.')
        }
        return
    }
    if ($volumes -notcontains "${formerProject}_codex-datenbank") { return }

    Write-Host "Daten der Gruppe «$formerProject» nach «$project» kopieren …"
    $names = @('codex-storage', 'codex-eingang', 'codex-datenbank' |
            Where-Object { $volumes -contains "${formerProject}_$_" })
    $running = @(Get-ProjectContainer $formerProject -Running)
    $moved = $false
    try {
        & docker volume create $marker | Out-Null
        if ($LASTEXITCODE -ne 0) { return }
        if ($running.Count -gt 0) {
            # PostgreSQL braucht Zeit, um sauber zu schliessen
            & docker stop -t 60 @running | Out-Null
            if ($LASTEXITCODE -ne 0) { return }
        }
        foreach ($name in $names) {
            $target = "${project}_$name"
            if ($volumes -contains $target) {
                # unvollständig, aus dem abgebrochenen Versuch
                & docker volume rm $target | Out-Null
                if ($LASTEXITCODE -ne 0) { return }
            }
            & docker volume create --label "com.docker.compose.project=$project" `
                --label "com.docker.compose.volume=$name" $target | Out-Null
            if ($LASTEXITCODE -ne 0) { return }
            & docker run --rm --network none --entrypoint cp --volume "${formerProject}_${name}:/alt:ro" `
                --volume "${target}:/neu" postgres:18 --archive /alt/. /neu/
            if ($LASTEXITCODE -ne 0) { return }
        }
        & docker volume rm $marker | Out-Null
        if ($LASTEXITCODE -ne 0) { return }
        $moved = $true
    } finally {
        if (-not $moved) {
            if ($running.Count -gt 0) { & docker start @running | Out-Null }
            Stop-WithMessage ("Die Daten liessen sich nicht kopieren, siehe Meldung oben. " +
                "Die Gruppe «$formerProject» und ihre Daten sind unverändert.")
        }
    }

    if ($containers.Count -gt 0) { & docker rm @containers | Out-Null }
    if (@(& docker network ls --quiet --filter "name=^${formerProject}_default$").Count -gt 0) {
        & docker network rm "${formerProject}_default" | Out-Null
    }
    Write-Host "Die bisherigen Daten bleiben als Sicherung stehen: Volumes ${formerProject}_…"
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

    $containers = @(Get-ProjectContainer $project) + @(Get-ProjectContainer $formerProject)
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

    $volumes = @(Get-VolumeName | Where-Object {
            $_ -eq "${project}_codex-datenbank" -or ($formerProject -and $_ -eq "${formerProject}_codex-datenbank")
        })
    if ($containers.Count -gt 0 -or $volumes.Count -gt 0) {
        Stop-WithMessage ("Es gibt bereits Daten ($($volumes -join ', ')), aber kein Passwort dazu.`n" +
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

        Move-FormerProject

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

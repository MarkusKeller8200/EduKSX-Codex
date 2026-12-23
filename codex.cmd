@echo off
rem EduKSX-Codex im lokalen Docker bauen und starten, siehe codex.ps1
rem Die Ausfuehrungsrichtlinie gilt nur fuer diesen Aufruf. Ohne Angaben (Doppelklick) bleibt das Fenster offen.
rem In Klammern, weil sich diese Datei beim Aktualisieren selbst aendern kann
(
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0codex.ps1" %*
    if "%~1"=="" pause
    call exit /b %%errorlevel%%
)

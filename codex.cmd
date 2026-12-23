@echo off
rem EduKSX-Codex im lokalen Docker bauen und starten, siehe codex.ps1
rem Die Ausfuehrungsrichtlinie gilt nur fuer diesen Aufruf.
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0codex.ps1" %*
set "codex_ergebnis=%errorlevel%"
rem Ohne Angaben (Doppelklick) bleibt das Fenster offen
if "%~1"=="" pause
exit /b %codex_ergebnis%

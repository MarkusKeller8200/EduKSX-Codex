@echo off
rem Neuesten Stand holen, Image neu bauen und den laufenden Container ersetzen, siehe codex.ps1
rem In Klammern, weil sich diese Datei beim Aktualisieren selbst aendern kann
(
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0codex.ps1" aktualisieren %*
    if "%~1"=="" pause
    call exit /b %%errorlevel%%
)

@echo off
cd /d "%~dp0"
powershell.exe -NoProfile -File "%~dp0tools\run.ps1" artisan serve --host=127.0.0.1 --port=8000
pause

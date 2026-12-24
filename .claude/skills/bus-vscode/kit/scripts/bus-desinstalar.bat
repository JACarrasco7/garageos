@echo off
cd /d "%~dp0.."
powershell -NoProfile -Command "Get-ScheduledTask | Where-Object { $_.Actions[0].WorkingDirectory -eq (Get-Location).Path -and $_.Actions[0].Arguments -like '*bus-asegurar.vbs*' } | Unregister-ScheduledTask -Confirm:$false"
pause

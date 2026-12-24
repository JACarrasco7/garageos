@echo off
rem Instala la tarea programada del bus de este proyecto: cada 3 minutos mira si Claude ha dejado
rem trabajo en el bus y, solo si lo hay, arranca el vigilante sin ventana.
rem No se ejecuta al iniciar sesion ni deja nada abierto: sin trabajo, el vigilante se cierra a los 15 min.
rem 7-dic: funciona tambien con bateria y se recupera sola al volver de suspension.
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0bus-instalar.ps1"
if errorlevel 1 (echo No se pudo crear la tarea.) else (echo Para quitarla: scripts\bus-desinstalar.bat)
rem Arranca ya el vigilante si hay trabajo pendiente (no hace falta esperar 3 minutos).
node scripts\bus-ciclo.cjs asegurar --si-hay-trabajo
node scripts\bus-ciclo.cjs lista
pause

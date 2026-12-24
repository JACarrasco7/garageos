@echo off
cd /d "%~dp0.."
rem Arranca el vigilante del bus sin ventana y ensena el estado.
node scripts\bus-ciclo.cjs asegurar
node scripts\bus-ciclo.cjs lista
timeout /t 10

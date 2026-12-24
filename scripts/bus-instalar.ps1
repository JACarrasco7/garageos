# Instala (o reinstala) la tarea programada del bus de ESTE proyecto (una por proyecto).
# Cada 3 minutos mira si hay trabajo y, solo entonces, arranca el vigilante sin ventana.
$raiz = Split-Path -Parent $PSScriptRoot
$conf = Join-Path $raiz 'scripts\bus.config.json'
$nombre = Split-Path -Leaf $raiz
$tarea = $null
if (Test-Path $conf) { $c = Get-Content $conf -Raw -Encoding UTF8 | ConvertFrom-Json; if ($c.nombre) { $nombre = $c.nombre }; $tarea = $c.tarea }
if (-not $tarea) { $tarea = "Bus-$nombre" }
$vbs = Join-Path $raiz 'scripts\bus-asegurar.vbs'
$accion = New-ScheduledTaskAction -Execute 'wscript.exe' -Argument "`"$vbs`"" -WorkingDirectory $raiz
$disparo = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 3)
$ajustes = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable `
    -ExecutionTimeLimit (New-TimeSpan -Minutes 5) -MultipleInstances IgnoreNew
$previa = Get-ScheduledTask -TaskName $tarea -ErrorAction SilentlyContinue
if ($previa -and $previa.Actions[0].WorkingDirectory -ne $raiz) { Write-Error "La tarea $tarea ya es de otra carpeta ($($previa.Actions[0].WorkingDirectory)). Cambia 'nombre' en scripts\bus.config.json."; exit 1 }
Register-ScheduledTask -TaskName $tarea -Action $accion -Trigger $disparo -Settings $ajustes -Force | Out-Null
Write-Host "Tarea $tarea instalada para $raiz."

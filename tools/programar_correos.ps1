# OPCIONAL: reintenta cada minuto los correos que fallaron (Programador de tareas de Windows).
# Los correos ya se envían al momento; esto solo automatiza los reintentos.
# Ejecutar UNA vez, en PowerShell:   powershell -ExecutionPolicy Bypass -File tools\programar_correos.ps1
# Para quitarlo:                      Unregister-ScheduledTask -TaskName 'Ticket Liga - Enviar correos'
#
# Usa php-win.exe (no abre ventana). Corre mientras la sesión de Windows esté iniciada.
# El resultado de cada envío queda en storage\logs\correos.log y en la tabla cola_correos.

$proyecto = Split-Path -Parent $PSScriptRoot
$php = 'C:\xampp\php\php-win.exe'
$nombre = 'Ticket Liga - Enviar correos'

if (-not (Test-Path $php)) {
    Write-Error "No se encontró $php. Ajusta la ruta de PHP en este script."
    exit 1
}

$accion = New-ScheduledTaskAction -Execute $php `
    -Argument "`"$proyecto\tools\enviar_correos.php`"" `
    -WorkingDirectory $proyecto
$disparador = New-ScheduledTaskTrigger -Once -At (Get-Date).Date `
    -RepetitionInterval (New-TimeSpan -Minutes 1)
$ajustes = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew `
    -ExecutionTimeLimit (New-TimeSpan -Minutes 10) -StartWhenAvailable `
    -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries

Register-ScheduledTask -TaskName $nombre `
    -Description 'Envía los correos pendientes de la Plataforma de Tareas Liga (tools/enviar_correos.php)' `
    -Action $accion -Trigger $disparador -Settings $ajustes -Force | Out-Null

Start-ScheduledTask -TaskName $nombre
Write-Host "Listo: '$nombre' corre cada minuto." -ForegroundColor Green

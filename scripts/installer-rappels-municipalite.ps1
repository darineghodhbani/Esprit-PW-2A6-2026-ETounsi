param([string]$Php = 'C:\\xampp\\php\\php.exe', [string]$NomTache = 'E-Tounsi-Municipalite-Rappels')
$ErrorActionPreference = 'Stop'
$racine = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$script = Join-Path $PSScriptRoot 'rappels-municipalite.php'
if (-not (Test-Path -LiteralPath $Php -PathType Leaf)) { throw 'Exécutable PHP introuvable.' }
$existante = Get-ScheduledTask -TaskName $NomTache -ErrorAction SilentlyContinue
if ($existante) { throw "La tâche $NomTache existe déjà. Choisissez un autre nom avec -NomTache." }
$action = New-ScheduledTaskAction -Execute $Php -Argument ('"' + $script + '"') -WorkingDirectory $racine
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 15)
$principal = New-ScheduledTaskPrincipal -UserId ([System.Security.Principal.WindowsIdentity]::GetCurrent().Name) -LogonType Interactive -RunLevel Limited
$settings = New-ScheduledTaskSettingsSet -Hidden -MultipleInstances IgnoreNew -StartWhenAvailable
Register-ScheduledTask -TaskName $NomTache -Action $action -Trigger $trigger -Principal $principal -Settings $settings -Description 'Rappels municipaux E-Tounsi' | Out-Null
Write-Output "Tâche installée : $NomTache"

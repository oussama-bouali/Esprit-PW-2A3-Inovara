[CmdletBinding()]
param(
    [ValidateSet('Localhost','WiFi','Hotspot')][string]$Mode = 'Localhost',
    [ValidateRange(1024,65535)][int]$Port = 8081,
    [string]$Php = 'D:\php-8.4.28-nts-Win32-vs17-x64\php.exe'
)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
if (!(Test-Path -LiteralPath $Php -PathType Leaf)) { throw 'PHP introuvable.' }
$ip = '127.0.0.1'
$prefix = 32
if ($Mode -eq 'Hotspot') {
    $network = Get-NetIPAddress -AddressFamily IPv4 -IPAddress '192.168.137.1' -ErrorAction SilentlyContinue
    if (!$network) { throw 'Activez le point d’accès mobile Windows avant de lancer ce mode.' }
    $ip = $network.IPAddress
    $prefix = $network.PrefixLength
}
if ($Mode -eq 'WiFi') {
    $wifi = Get-NetConnectionProfile | Where-Object {
        $_.NetworkCategory -eq 'Private' -and (Get-NetAdapter -InterfaceIndex $_.InterfaceIndex).NdisPhysicalMedium -eq 9
    } | Select-Object -First 1
    if (!$wifi) { throw 'Aucune interface Wi-Fi connectée et marquée Privé.' }
    $network = Get-NetIPAddress -InterfaceIndex $wifi.InterfaceIndex -AddressFamily IPv4 | Where-Object {
       $_.IPAddress -match '^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)'
    } | Select-Object -First 1
    if (!$network) { throw 'Aucune IPv4 privée sur le Wi-Fi sélectionné.' }
    $ip = $network.IPAddress
    $prefix = $network.PrefixLength
}
$listeners = @(netstat.exe -ano -p TCP | Where-Object { $_ -match '\sLISTENING\s+\d+' })
$mysql = @($listeners | Where-Object { ($_ -split '\s+' | Where-Object {$_})[1] -match ':3306$' })
if (!$mysql -or ($mysql | Where-Object { ($_ -split '\s+' | Where-Object {$_})[1] -notin @('127.0.0.1:3306','[::1]:3306') })) {
    throw 'MySQL doit écouter uniquement en boucle locale sur le port 3306.'
}
$blocked = @("${ip}:$Port","0.0.0.0:$Port","[::]:$Port")
if ($listeners | Where-Object { ($_ -split '\s+' | Where-Object {$_})[1] -in $blocked }) {
    throw "Adresse ${ip}:$Port occupée. Arrêtez seulement l’ancienne instance de démonstration ou choisissez un autre port."
}
$env:AGRIGREEN_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=agrigreen_module_c_s12_test_qr;charset=utf8mb4'
& $Php -r 'require ''config/database.php''; database()->query(''SELECT id FROM residu_qr_visites LIMIT 0'');'
if ($LASTEXITCODE -ne 0) { throw 'Base de démonstration inaccessible ou migration Module C manquante.' }
$env:APP_BASE_URL = if ($Mode -eq 'Localhost') { '' } else { "http://${ip}:$Port" }
$env:AGRIGREEN_DEMO_BIND = $ip
$env:AGRIGREEN_DEMO_PREFIX = $prefix
Write-Host "PC : http://${ip}:$Port/"
if ($Mode -ne 'Localhost') { Write-Host "iPhone sur le même réseau privé : $env:APP_BASE_URL/" }
else { Write-Host 'En mode Localhost, les QR mobiles nécessitent un redémarrage en mode WiFi ou Hotspot.' }
Write-Host 'Ctrl+C : arrêt. Gardez le pare-feu Windows actif.'
& $Php -d display_errors=0 -S "${ip}:$Port" router-module-c-demo.php

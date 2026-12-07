[CmdletBinding()]
param(
    [ValidateRange(1024,65535)][int]$Port = 8081,
    [ValidatePattern('^agrigreen_module_c_s12_test(?:_[a-z0-9_]+)?$')][string]$Database = 'agrigreen_module_c_s12_test_qr',
    [string]$Php = 'D:\php-8.4.28-nts-Win32-vs17-x64\php.exe'
)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
if (!(Test-Path -LiteralPath $Php -PathType Leaf)) { throw "PHP introuvable: $Php" }
& $Php -r 'exit(extension_loaded(''pdo_mysql'') && extension_loaded(''zlib'') && extension_loaded(''iconv'') ? 0 : 1);'
if ($LASTEXITCODE -ne 0) { throw 'PHP doit charger pdo_mysql, zlib et iconv.' }

# Select a private local IPv4 on the interface with the best default route.
$route = Get-NetRoute -DestinationPrefix '0.0.0.0/0' | Where-Object { $_.NextHop -ne '0.0.0.0' } |
    Sort-Object @{Expression={$_.RouteMetric + $_.InterfaceMetric}} | Select-Object -First 1
if (!$route) { throw 'Aucun accès réseau IPv4 détecté.' }
$ip = Get-NetIPAddress -InterfaceIndex $route.InterfaceIndex -AddressFamily IPv4 |
    Where-Object { $_.IPAddress -match '^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)' } |
    Select-Object -ExpandProperty IPAddress -First 1
if (!$ip) { throw 'Aucune IPv4 privée détectée sur cette interface.' }
$url = "http://${ip}:$Port"
Write-Host "IPv4: $ip. URL prévue (PC et téléphone): $url"
$profile = Get-NetConnectionProfile -InterfaceIndex $route.InterfaceIndex
if ($profile.NetworkCategory -ne 'Private') { throw 'Sélectionnez un réseau privé de confiance avant le démarrage LAN.' }

$listeners = @(netstat.exe -ano -p TCP | Where-Object { $_ -match '\sLISTENING\s+\d+' })
$mysql = @($listeners | Where-Object { ($_ -split '\s+' | Where-Object {$_})[1] -match ':3306$' })
if (!$mysql) { throw 'MySQL doit écouter sur 127.0.0.1:3306.' }
foreach ($line in $mysql) {
    $endpoint = ($line -split '\s+' | Where-Object {$_})[1]
    if ($endpoint -notin @('127.0.0.1:3306','[::1]:3306')) {
        throw "MySQL écoute sur $endpoint. Dans XAMPP, lier MySQL à 127.0.0.1 et redémarrer seulement MySQL avant le démarrage LAN."
    }
}
if ($listeners | Where-Object { ($_ -split '\s+' | Where-Object {$_})[1] -match ":$Port$" }) {
    throw "Port $Port occupé. Choisissez un autre port avec -Port."
}
$env:AGRIGREEN_DSN = "mysql:host=127.0.0.1;port=3306;dbname=$Database;charset=utf8mb4"
& $Php -r 'require ''config/database.php''; database()->query(''SELECT a.id, a.quantite_initiale, d.id FROM residu_annonces a LEFT JOIN residu_demandes d ON d.annonce_id = a.id LIMIT 0'');'
if ($LASTEXITCODE -ne 0) { throw 'Base de démonstration inaccessible ou migration Module C manquante' }
Write-Host "PC et téléphone : $url"
Write-Host 'Connectez les deux appareils au même Wi-Fi privé. Gardez le pare-feu activé et utilisez des comptes de démonstration.'
Write-Host 'Si Windows bloque la connexion, autorisez uniquement le port du serveur PHP pour le profil Privé et le sous-réseau local.'
Write-Host 'Ctrl+C arrête le serveur.'
& $Php -d display_errors=0 -S "${ip}:$Port" router.php

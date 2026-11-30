# Lanceur Windows : réutilise le mot de passe configuré ou le demande sans le stocker sur disque.
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (-not $env:AGRIGREEN_DB_PASSWORD) {
    $secret = Read-Host 'Mot de passe MySQL (le compte root de votre installation)' -AsSecureString
    $env:AGRIGREEN_DB_PASSWORD = [System.Net.NetworkCredential]::new('', $secret).Password
}
& php -r "exit(extension_loaded('pdo_mysql') ? 0 : 1);"
if ($LASTEXITCODE -ne 0) { throw 'PHP pdo_mysql est absent : activez extension=pdo_mysql dans php.ini.' }
& php tools/setup.php install
if ($LASTEXITCODE -ne 0) { throw 'MySQL inaccessible : contrôlez le mot de passe, le service et le port 3306.' }
& php tests/verifier-modules.php
if ($LASTEXITCODE -ne 0) { throw 'La vérification des tables a échoué. Vérifiez le message ci-dessus.' }
Write-Host 'AgriGreen prêt : http://127.0.0.1:8012/' -ForegroundColor Green
Write-Host 'Appuyez sur Ctrl+C pour arrêter le serveur.'
& php -S 127.0.0.1:8012 router.php

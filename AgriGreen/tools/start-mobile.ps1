# Ouvre AgriGreen sur un telephone, meme hors du Wi-Fi du PC, par un tunnel HTTPS temporaire. Aucun compte requis.
# cloudflared (s'il est installe) garde la meme adresse tant que la fenetre est ouverte. Sinon localhost.run par SSH,
# qui change d'adresse et ralentit le site. Fermer la fenetre coupe l'acces.
[CmdletBinding()]
param([ValidateRange(1024, 65535)][int]$Port = 8014)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$local = Join-Path (Split-Path -Parent $project) '.agrigreen-local'
$null = [IO.Directory]::CreateDirectory($local)
$urlFile = Join-Path $local 'public-url.txt'
$log = Join-Path $local 'tunnel.log'
$site = "http://127.0.0.1:$Port/index.php?page=connexion"
$server = $null
$tunnel = $null

# Une autre fenetre tient deja le tunnel (elle rafraichit ce fichier toutes les 3 secondes).
$active = Get-Item -LiteralPath $urlFile -ErrorAction SilentlyContinue
if ($active -and ((Get-Date) - $active.LastWriteTime).TotalSeconds -lt 15) {
    Write-Host 'AgriGreen est deja ouvert aux telephones dans une autre fenetre :'
    Write-Host ([IO.File]::ReadAllText($urlFile)) -ForegroundColor Green
    exit 0
}

function Find-Php {
    $known = @(Get-Command php.exe -All -CommandType Application -ErrorAction SilentlyContinue | ForEach-Object { $_.Source })
    foreach ($pattern in 'C:\xampp\php\php.exe', 'D:\xampp\php\php.exe', 'D:\xammp\php\php.exe', 'C:\php*\php.exe', 'D:\php*\php.exe') {
        $known += @(Get-Item -Path $pattern -ErrorAction SilentlyContinue | ForEach-Object { $_.FullName })
    }
    foreach ($candidate in $known) {
        & $candidate -r "exit(PHP_VERSION_ID >= 80100 && extension_loaded('pdo_mysql') ? 0 : 1);" | Out-Null
        if ($LASTEXITCODE -eq 0) { return $candidate }
    }
    throw 'PHP 8.1 ou plus avec pdo_mysql est introuvable.'
}

function Find-Cloudflared {
    $command = Get-Command cloudflared.exe -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($command) { return $command.Source }
    foreach ($path in "$env:LOCALAPPDATA\Microsoft\WinGet\Links\cloudflared.exe",
        "${env:ProgramFiles(x86)}\cloudflared\cloudflared.exe", "$env:ProgramFiles\cloudflared\cloudflared.exe") {
        if (Test-Path -LiteralPath $path -PathType Leaf) { return $path }
    }
}

function Test-Site {
    try {
        return (Invoke-WebRequest -UseBasicParsing -Uri $site -TimeoutSec 3).Content -match 'AgriGreen'
    } catch { return $false }
}

function Stop-Tree($process) {
    if ($process -and !$process.HasExited) { & taskkill.exe /PID $process.Id /T /F | Out-Null }
}

function Read-TunnelLog {
    # Les fichiers restent ouverts en ecriture par le tunnel : lecture partagee.
    $content = ''
    foreach ($path in $log, "$log.err") {
        if (!(Test-Path -LiteralPath $path)) { continue }
        $stream = [IO.File]::Open($path, 'Open', 'Read', 'ReadWrite')
        try { $content += ([IO.StreamReader]::new($stream)).ReadToEnd() } finally { $stream.Dispose() }
    }
    return $content
}

try {
    if (Test-Path -LiteralPath $urlFile) { Remove-Item -LiteralPath $urlFile }
    $cloudflared = Find-Cloudflared
    if (!$cloudflared -and !(Get-Command ssh.exe -ErrorAction SilentlyContinue)) {
        throw 'Le client OpenSSH de Windows est absent (Parametres > Fonctionnalites facultatives > Client OpenSSH).'
    }
    if (!(Test-Site)) {
        $env:PATH = (Split-Path -Parent (Find-Php)) + ';' + $env:PATH
        $server = Start-Process powershell.exe -PassThru -NoNewWindow -ArgumentList @(
            '-NoLogo', '-NoProfile', '-ExecutionPolicy', 'Bypass',
            '-File', "`"$(Join-Path $PSScriptRoot 'start-local-php.ps1')`"", '-BindAddress', "127.0.0.1:$Port")
        while (!(Test-Site)) {
            if ($server.HasExited) { throw 'AgriGreen ne demarre pas. Verifiez que MySQL est lance dans XAMPP.' }
            Start-Sleep -Milliseconds 700
        }
    }

    Write-Host ''
    Write-Host 'Attention : tant que cette fenetre est ouverte, le site est accessible sur Internet.' -ForegroundColor Yellow
    $shown = ''
    while ($true) {
        if ($server -and $server.HasExited) { throw 'Le serveur AgriGreen s''est arrete.' }
        if (!$tunnel -or $tunnel.HasExited) {
            if (Test-Path -LiteralPath $urlFile) { Remove-Item -LiteralPath $urlFile }
            if ($tunnel) { Write-Host 'Connexion perdue, nouvelle tentative...'; Start-Sleep -Seconds 5 }
            [IO.File]::WriteAllText($log, '')
            [IO.File]::WriteAllText("$log.err", '')
            if ($cloudflared) {
                $program = $cloudflared
                $options = @('tunnel', '--no-autoupdate', '--url', "http://127.0.0.1:$Port")
            } else {
                $program = 'ssh.exe'
                $options = @('-T', '-o', 'StrictHostKeyChecking=accept-new', '-o', 'UserKnownHostsFile=tunnel_known_hosts',
                '-o', 'ServerAliveInterval=30', '-o', 'ExitOnForwardFailure=yes', '-o', 'IdentitiesOnly=yes',
                '-o', 'PubkeyAuthentication=no', '-o', 'ConnectTimeout=20',
                '-R', "80:127.0.0.1:$Port", 'nokey@localhost.run')
            }
            $tunnel = Start-Process $program -PassThru -NoNewWindow -WorkingDirectory $local `
                -RedirectStandardOutput $log -RedirectStandardError "$log.err" -ArgumentList $options
            $null = $tunnel.Handle
        }
        # La derniere adresse annoncee est la bonne.
        $found = [regex]::Matches((Read-TunnelLog), 'https://(?!api\.)[a-z0-9.-]+\.(?:lhr\.life|trycloudflare\.com)')
        if ($found.Count) {
            $url = $found[$found.Count - 1].Value
            # La date du fichier sert de signal de vie : l'affiche ignore une adresse trop ancienne.
            [IO.File]::WriteAllText($urlFile, $url)
            if ($url -ne $shown) {
                $shown = $url
                Write-Host ''
                Write-Host "Sur l'iPhone (Safari) : $url" -ForegroundColor Green
                Write-Host "Sur ce PC             : http://127.0.0.1:$Port/"
                Write-Host 'Gardez cette fenetre ouverte ; Ctrl+C pour arreter.'
            }
        }
        Start-Sleep -Seconds 3
    }
} catch {
    Write-Host $_.Exception.Message -ForegroundColor Red
} finally {
    if (Test-Path -LiteralPath $urlFile) { Remove-Item -LiteralPath $urlFile }
    Stop-Tree $tunnel
    Stop-Tree $server
}

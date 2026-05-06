<?php
/**
 * download_installer.php
 * Generates a Hybrid polyglot (BAT + PS1) installer.
 * Fixed the critical 404 port issue.
 */
session_start();
require_once '../includes/db_connect.php';
if (!isset($_SESSION['admin_id'])) { http_response_code(403); exit('Unauthorized'); }
require_once '../includes/config.php';

$server_ip = $_SERVER['SERVER_ADDR'] ?? $_SERVER['LOCAL_ADDR'] ?? '';
if (empty($server_ip) || $server_ip === '::1' || $server_ip === '127.0.0.1') {
    $server_ip = gethostbyname(gethostname());
}

// Ensure the port is appended if XAMPP uses a custom port (like 8080)
$port = $_SERVER['SERVER_PORT'] ?? 80;
$port_suffix = ($port != 80 && $port != 443) ? ":{$port}" : "";
$server_base = "http://{$server_ip}{$port_suffix}";

$api_key = API_SECRET_KEY;

// ── BUILD HYBRID BAT/PS1 SCRIPT ──

$bat = <<<POLYGLOT
<# : batch wrapper starts here
@echo off
setlocal
color 0A
title ESCFS Agent Installer - DICT Digos City

echo.
echo  =============================================================
echo   DICT ESCFS Agent Installer
echo   Server: {$server_base}
echo  =============================================================
echo  [*] Bootstrapping installer, please wait...

set "FILE_PATH=%~f0"
powershell -NoProfile -ExecutionPolicy Bypass -Command "Invoke-Command -ScriptBlock ([ScriptBlock]::Create((Get-Content -LiteralPath \$env:FILE_PATH -Raw)))"

timeout /t 3 >nul
exit /b %errorlevel%
#>

# =================================================================================================
# POWERSHELL PAYLOAD STARTS HERE 
# Completely bypasses execution policies, no batch escaping issues, no Stage 2 downloads.
# =================================================================================================

[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12 -bor [Net.SecurityProtocolType]::Tls11 -bor [Net.SecurityProtocolType]::Tls

\$ServerBase = "{$server_base}"
\$ApiKey     = "{$api_key}"

\$ServerURL  = "\$ServerBase/ESCFS/api"
\$AgentURL   = "\$ServerBase/ESCFS/client/agent.py"
\$InstallDir = "C:\ESCFS-Agent"
\$TaskName   = "ESCFS-DICT-Agent"
\$ConfigPath = "\$InstallDir\config.json"
\$AgentPath  = "\$InstallDir\agent.py"

function Show-Step {
    param([int]\$N, [int]\$Total, [string]\$Text)
    Write-Host ""
    Write-Host "[\$N/\$Total] " -NoNewline -ForegroundColor White
    Write-Host \$Text -ForegroundColor Cyan
}

function Show-OK   { param([string]\$T) Write-Host "      [OK] \$T"   -ForegroundColor Green  }
function Show-Warn { param([string]\$T) Write-Host "      [!!] \$T"   -ForegroundColor Yellow }
function Show-Fail { param([string]\$T) Write-Host "   [ERROR] \$T"   -ForegroundColor Red    }

Write-Host ""
Write-Host "  =================================================" -ForegroundColor Cyan
Write-Host "   DICT ESCFS Agent Setup — Running Native Setup"     -ForegroundColor Cyan
Write-Host "  =================================================" -ForegroundColor Cyan
Write-Host ""

# ── Step 1: Create install directory ─────────────────────────────────────────
Show-Step 1 7 "Creating install directory..."
try {
    New-Item -ItemType Directory -Path \$InstallDir -Force -ErrorAction Stop | Out-Null
    Show-OK \$InstallDir
} catch {
    Show-Fail "Cannot create \$InstallDir : \$_"
    Read-Host "Press Enter to exit" ; exit 1
}

# ── Step 2: Find Python ───────────────────────────────────────────────────────
Show-Step 2 7 "Searching for Python 3..."

\$PythonExe  = \$null
\$PythonwExe = \$null

\$versions = @("314","313","312","311","310","39","38")
\$roots    = @(
    "\$env:LOCALAPPDATA\Programs\Python",
    "C:\",
    "C:\Program Files",
    "C:\Program Files (x86)",
    "\$env:USERPROFILE\AppData\Local\Programs\Python"
)

foreach (\$ver in \$versions) {
    foreach (\$root in \$roots) {
        \$candidate = "\$root\Python\$ver\python.exe"
        if (Test-Path \$candidate) {
            \$PythonExe  = \$candidate
            \$PythonwExe = "\$root\Python\$ver\pythonw.exe"
            break
        }
    }
    if (\$PythonExe) { break }
}

if (-not \$PythonExe) {
    try {
        \$pyPath = & py -3 -c "import sys; print(sys.executable)" 2>\$null
        if (\$pyPath -and (Test-Path \$pyPath)) {
            \$PythonExe  = \$pyPath
            \$PythonwExe = Join-Path (Split-Path \$pyPath) "pythonw.exe"
        }
    } catch {}
}

if (-not \$PythonExe) {
    try {
        \$pyPath = & python -c "import sys; print(sys.executable)" 2>\$null
        if (\$pyPath -and (Test-Path \$pyPath)) {
            \$PythonExe  = \$pyPath
            \$PythonwExe = Join-Path (Split-Path \$pyPath) "pythonw.exe"
        }
    } catch {}
}

if (-not \$PythonExe) {
    Show-Warn "Python not found. Trying winget..."
    try {
        \$wg = Get-Command winget -ErrorAction SilentlyContinue
        if (\$wg) {
            & winget install --id Python.Python.3.11 -e --silent --accept-package-agreements --accept-source-agreements 2>\$null
            Start-Sleep -Seconds 6
            foreach (\$ver in @("311","312","310")) {
                foreach (\$root in \$roots) {
                    \$candidate = "\$root\Python\$ver\python.exe"
                    if (Test-Path \$candidate) {
                        \$PythonExe  = \$candidate
                        \$PythonwExe = "\$root\Python\$ver\pythonw.exe"
                        break
                    }
                }
                if (\$PythonExe) { break }
            }
        }
    } catch {}
}

if (-not \$PythonExe) {
    Show-Warn "Downloading Python 3.11 installer (~25 MB)..."
    \$pyInstaller = "\$env:TEMP\python_escfs_setup.exe"
    try {
        \$wc = New-Object Net.WebClient
        \$wc.DownloadFile("https://www.python.org/ftp/python/3.11.9/python-3.11.9-amd64.exe", \$pyInstaller)
    } catch {
        Show-Fail "Cannot download Python: \$_"
        Show-Fail "Install Python 3 manually from https://www.python.org then re-run this installer."
        Read-Host "Press Enter to exit" ; exit 1
    }

    Show-Warn "Installing Python silently (1-2 minutes)..."
    \$exitCode = (Start-Process \$pyInstaller -ArgumentList "/quiet InstallAllUsers=1 PrependPath=1 Include_test=0" -Wait -PassThru).ExitCode
    if (\$exitCode -ne 0) {
        \$exitCode = (Start-Process \$pyInstaller -ArgumentList "/quiet InstallAllUsers=0 PrependPath=1 Include_test=0" -Wait -PassThru).ExitCode
    }
    Remove-Item \$pyInstaller -Force -ErrorAction SilentlyContinue

    Start-Sleep -Seconds 6
    foreach (\$ver in @("311","312","310")) {
        foreach (\$root in \$roots) {
            \$candidate = "\$root\Python\$ver\python.exe"
            if (Test-Path \$candidate) {
                \$PythonExe  = \$candidate
                \$PythonwExe = "\$root\Python\$ver\pythonw.exe"
                break
            }
        }
        if (\$PythonExe) { break }
    }
}

if (-not \$PythonExe) {
    Show-Fail "Python installation failed. Please install Python 3 from https://www.python.org"
    Read-Host "Press Enter to exit" ; exit 1
}

try {
    \$ver = & "\$PythonExe" --version 2>&1
    Show-OK "Found: \$ver"
    Show-OK "Path : \$PythonExe"
} catch {
    Show-Fail "Python at \$PythonExe won't execute."
    Read-Host "Press Enter to exit" ; exit 1
}

# ── Step 3: Install Python packages ──────────────────────────────────────────
Show-Step 3 7 "Installing Python packages (may take 2-3 minutes)..."

\$packages = @("requests","psutil","pyautogui","pygetwindow","flask","flask-cors","mss","pynput","Pillow")

& "\$PythonExe" -m pip install --upgrade pip --quiet --disable-pip-version-check 2>\$null
& "\$PythonExe" -m pip install @packages --quiet --disable-pip-version-check 2>\$null

if (\$LASTEXITCODE -ne 0) {
    Show-Warn "Retrying with --user flag..."
    & "\$PythonExe" -m pip install @packages --user --quiet --disable-pip-version-check 2>\$null
}

\$ok = & "\$PythonExe" -c "import requests, psutil; print('ok')" 2>\$null
if (\$ok -ne "ok") {
    foreach (\$pkg in @("requests","psutil")) { & "\$PythonExe" -m pip install \$pkg --quiet 2>\$null }
    \$ok = & "\$PythonExe" -c "import requests, psutil; print('ok')" 2>\$null
    if (\$ok -ne "ok") {
        Show-Fail "Could not install core packages via pip."
        Read-Host "Press Enter to exit" ; exit 1
    }
}
Show-OK "Packages installed."

# ── Step 4: Download agent.py ─────────────────────────────────────────────────
Show-Step 4 7 "Downloading agent from server..."
try {
    \$wc = New-Object Net.WebClient
    \$wc.DownloadFile(\$AgentURL, \$AgentPath)
    Show-OK "agent.py downloaded."
} catch {
    Show-Fail "Cannot download agent.py from \$AgentURL"
    Show-Fail "Error: \$_"
    Show-Fail "Make sure XAMPP is running and this PC can ping \$ServerBase"
    Read-Host "Press Enter to exit" ; exit 1
}

# ── Step 5: Write config.json ─────────────────────────────────────────────────
Show-Step 5 7 "Writing configuration..."
\$configJson = "{
    `"server_url`": `"\$ServerURL`",
    `"api_key`": `"\$ApiKey`",
    `"log_interval`": 5.0,
    `"command_interval`": 3.0,
    `"block_fetch_interval`": 60,
    `"stream_port`": 5555,
    `"stream_quality`": 65,
    `"stream_fps`": 30
}"
[System.IO.File]::WriteAllText(\$ConfigPath, \$configJson)
Show-OK "config.json written."

# ── Step 6: Firewall rule ─────────────────────────────────────────────────────
Show-Step 6 7 "Configuring Windows Firewall (port 5555)..."
try {
    & netsh advfirewall firewall delete rule name="ESCFS-Stream" 2>\$null | Out-Null
    & netsh advfirewall firewall add rule name="ESCFS-Stream" dir=in action=allow protocol=TCP localport=5555 profile=any 2>\$null | Out-Null
    Show-OK "Port 5555 opened for live stream."
} catch {
    Show-Warn "Firewall config failed: \$_"
}

# ── Step 7: Scheduled task + launch ──────────────────────────────────────────
Show-Step 7 7 "Registering auto-start and launching agent..."

\$RunExe = if (Test-Path \$PythonwExe) { \$PythonwExe } else { \$PythonExe }

& schtasks /delete /tn \$TaskName /f 2>\$null | Out-Null

try {
    \$action    = New-ScheduledTaskAction -Execute "\$RunExe" -Argument "`"\$AgentPath`"" -WorkingDirectory "\$InstallDir"
    \$trigger   = New-ScheduledTaskTrigger -AtLogOn
    \$settings  = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -RestartCount 5 -RestartInterval (New-TimeSpan -Minutes 2)
    \$principal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest
    Register-ScheduledTask -TaskName \$TaskName -Action \$action -Trigger \$trigger -Settings \$settings -Principal \$principal -Force | Out-Null
    Show-OK "Auto-start task registered."
} catch {
    & schtasks /create /tn "\$TaskName" /tr "`"\$RunExe`" `"\$AgentPath`"" /sc ONLOGON /rl HIGHEST /f 2>\$null | Out-Null
    Show-Warn "Used fallback schtasks for registration."
}

try {
    Start-Process -FilePath "\$RunExe" -ArgumentList "`"\$AgentPath`"" -WorkingDirectory "\$InstallDir" -WindowStyle Hidden
    Show-OK "Agent started in background."
} catch {
    Show-Warn "Agent could not start immediately, but will run on next login."
}

Write-Host ""
Write-Host "  =================================================" -ForegroundColor Green
Write-Host "   INSTALLATION COMPLETE!"                           -ForegroundColor Green
Write-Host ""
Write-Host "   This PC will appear ONLINE on the ESCFS"         -ForegroundColor White
Write-Host "   Dashboard within 5-10 seconds."                  -ForegroundColor White
Write-Host ""
Write-Host "   Agent: \$AgentPath"                               -ForegroundColor White
Write-Host "  =================================================" -ForegroundColor Green
Write-Host ""
POLYGLOT;

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="Install_ESCFS_Agent.bat"');
header('Cache-Control: no-cache, no-store');
// Ensure proper CRLF endings for batch parser
$bat = str_replace("\n", "\r\n", str_replace("\r\n", "\n", $bat));
header('Content-Length: ' . strlen($bat));
echo $bat;
exit;
?>

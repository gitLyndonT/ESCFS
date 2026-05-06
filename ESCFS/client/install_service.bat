@echo off
:: ESCFS Agent - Windows Service Installer
:: Run this file as ADMINISTRATOR on PC6 to install the agent as a Windows service.
:: The agent will then auto-start every time the PC boots.

echo ========================================
echo  ESCFS Agent - Windows Service Installer
echo  DICT - Digos City
echo ========================================
echo.

:: --- Configuration ---
SET AGENT_DIR=%~dp0
SET PYTHON_PATH=python
SET SCRIPT_PATH=%AGENT_DIR%agent.py
SET SERVICE_NAME=ESCFS-Agent
SET SERVICE_DESC=DICT ESCFS Endpoint Security Agent

echo [*] Agent Directory: %AGENT_DIR%
echo [*] Script: %SCRIPT_PATH%
echo.

:: Check if NSSM exists
IF NOT EXIST "%AGENT_DIR%nssm.exe" (
    echo [!] NSSM not found. Downloading...
    powershell -Command "Invoke-WebRequest -Uri 'https://nssm.cc/release/nssm-2.24.zip' -OutFile '%AGENT_DIR%nssm.zip'"
    powershell -Command "Expand-Archive -Path '%AGENT_DIR%nssm.zip' -DestinationPath '%AGENT_DIR%nssm_temp' -Force"
    copy "%AGENT_DIR%nssm_temp\nssm-2.24\win64\nssm.exe" "%AGENT_DIR%nssm.exe" >nul
    rmdir /s /q "%AGENT_DIR%nssm_temp"
    del "%AGENT_DIR%nssm.zip"
    echo [*] NSSM downloaded successfully.
)

echo [*] Stopping old service (if exists)...
"%AGENT_DIR%nssm.exe" stop %SERVICE_NAME% 2>nul
"%AGENT_DIR%nssm.exe" remove %SERVICE_NAME% confirm 2>nul

echo [*] Installing new service...
"%AGENT_DIR%nssm.exe" install %SERVICE_NAME% "%PYTHON_PATH%" "%SCRIPT_PATH%"
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% Description "%SERVICE_DESC%"
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% Start SERVICE_AUTO_START
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% AppDirectory "%AGENT_DIR%"
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% AppStdout "%AGENT_DIR%agent_log.txt"
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% AppStderr "%AGENT_DIR%agent_error.txt"
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% AppRotateFiles 1
"%AGENT_DIR%nssm.exe" set %SERVICE_NAME% AppRotateBytes 5242880

echo [*] Starting service...
"%AGENT_DIR%nssm.exe" start %SERVICE_NAME%

echo.
echo ========================================
echo  Service installed and started!
echo  Name:  %SERVICE_NAME%
echo  Logs:  %AGENT_DIR%agent_log.txt
echo ========================================
echo.
pause

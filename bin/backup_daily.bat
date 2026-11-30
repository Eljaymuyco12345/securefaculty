@echo off
setlocal enabledelayedexpansion

REM SecureFaculty Automated 2:00 AM Cloud Backup (Windows Task Scheduler)
REM Resolves repository root relative to this script's location (bin\backup_daily.bat)
pushd "%~dp0.."
if errorlevel 1 (
    echo [ERROR] Failed to change directory to repository root.
    exit /b 1
)

if not exist "storage\logs" (
    mkdir "storage\logs"
)

set "PHP_BIN=php"
where php >nul 2>&1
if errorlevel 1 (
    if exist "C:\xampp\php\php.exe" (
        set "PHP_BIN=C:\xampp\php\php.exe"
    ) else (
        echo [%DATE% %TIME%] [ERROR] PHP CLI binary not found in PATH or C:\xampp\php\php.exe>> "storage\logs\backup_daily_task.log"
        popd
        exit /b 1
    )
)

echo [%DATE% %TIME%] [INFO] Launching cloud_backup.php via "%PHP_BIN%"...>> "storage\logs\backup_daily_task.log"
"%PHP_BIN%" bin\cloud_backup.php %* >> "storage\logs\backup_daily_task.log" 2>&1
set "EXIT_CODE=%ERRORLEVEL%"

echo [%DATE% %TIME%] [INFO] Finished with exit code %EXIT_CODE%.>> "storage\logs\backup_daily_task.log"
popd
exit /b %EXIT_CODE%

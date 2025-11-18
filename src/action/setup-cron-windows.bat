@echo off
REM Windows Task Scheduler Setup for Auto-Alpha Generation
REM Run this as Administrator to set up the cron job

echo ================================================
echo  Artha Solusi Aditama - Auto Alpha Cron Setup
echo ================================================
echo.

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% == 0 (
    echo [OK] Running as Administrator
) else (
    echo [ERROR] This script must be run as Administrator
    echo Right-click and select "Run as administrator"
    pause
    exit /b 1
)

echo.
echo Setting up daily auto-Alpha generation task...
echo.

REM Get current directory
set "CURRENT_DIR=%~dp0"
set "PHP_SCRIPT=%CURRENT_DIR%auto-alpha-cron.php"

REM Find PHP executable (common locations)
set "PHP_EXE="
if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if exist "C:\wamp64\bin\php\php7.4.33\php.exe" set "PHP_EXE=C:\wamp64\bin\php\php7.4.33\php.exe"
if exist "C:\php\php.exe" set "PHP_EXE=C:\php\php.exe"

if "%PHP_EXE%"=="" (
    echo [ERROR] PHP executable not found in common locations
    echo Please specify your PHP path manually:
    set /p PHP_EXE="Enter full path to php.exe: "
)

echo [INFO] Using PHP: %PHP_EXE%
echo [INFO] Script: %PHP_SCRIPT%
echo.

REM Delete existing task if it exists
echo Removing existing task (if any)...
schtasks /delete /tn "Artha_Auto_Alpha_Generation" /f >nul 2>&1

REM Create the scheduled task to run daily at midnight
echo Creating new scheduled task...
schtasks /create /tn "Artha_Auto_Alpha_Generation" /tr "\"%PHP_EXE%\" \"%PHP_SCRIPT%\"" /sc daily /st 00:01 /ru SYSTEM /f

if %errorLevel% == 0 (
    echo.
    echo [SUCCESS] Auto-Alpha generation task created successfully!
    echo.
    echo Task Details:
    echo - Task Name: Artha_Auto_Alpha_Generation
    echo - Schedule: Daily at 00:01 (12:01 AM)
    echo - Command: "%PHP_EXE%" "%PHP_SCRIPT%"
    echo - Run As: SYSTEM
    echo.
    echo You can manage this task in:
    echo Control Panel ^> Administrative Tools ^> Task Scheduler
    echo.
    echo To test the task manually, run:
    echo schtasks /run /tn "Artha_Auto_Alpha_Generation"
    echo.
    
    REM Ask if user wants to test now
    set /p TEST_NOW="Do you want to test the task now? (Y/N): "
    if /i "%TEST_NOW%"=="Y" (
        echo.
        echo Running test...
        schtasks /run /tn "Artha_Auto_Alpha_Generation"
        echo.
        echo Check the log file: %CURRENT_DIR%auto-alpha-cron.log
    )
) else (
    echo [ERROR] Failed to create scheduled task
    echo Error code: %errorLevel%
)

echo.
echo Manual Setup Instructions:
echo ========================
echo If automatic setup failed, you can create the task manually:
echo.
echo 1. Open Task Scheduler (taskschd.msc)
echo 2. Click "Create Basic Task"
echo 3. Name: Artha_Auto_Alpha_Generation
echo 4. Trigger: Daily
echo 5. Time: 12:01 AM (00:01)
echo 6. Action: Start a program
echo 7. Program: %PHP_EXE%
echo 8. Arguments: "%PHP_SCRIPT%"
echo 9. Finish
echo.

echo Alternative: XAMPP Cron
echo ======================
echo If using XAMPP, you can also set up using crontab:
echo.
echo 1. Open XAMPP Control Panel
echo 2. Go to Shell
echo 3. Run: crontab -e
echo 4. Add line: 1 0 * * * /c/xampp/php/php.exe "%PHP_SCRIPT%"
echo 5. Save and exit
echo.

pause
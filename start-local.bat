@echo off
rem =====================================================================
rem  Local development launcher (Windows + XAMPP). Not used in production.
rem
rem  Double-click this file, or run it from a terminal in this folder.
rem   1. Starts MySQL from XAMPP, unless something already listens on 3306.
rem   2. Opens the browser at http://127.0.0.1:8000
rem   3. Runs PHP's built-in server in this window. Close the window, or
rem      press Ctrl+C, to stop it.
rem =====================================================================
setlocal
cd /d "%~dp0"

set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"

rem -- 1. MySQL ---------------------------------------------------------
netstat -ano | findstr /R /C:":3306 .*LISTENING" >nul
if errorlevel 1 (
    if exist "C:\xampp\mysql_start.bat" (
        echo Starting MySQL from XAMPP in its own window...
        start "MySQL (XAMPP) - keep this window open" /min "C:\xampp\mysql_start.bat"
        timeout /t 6 /nobreak >nul
    ) else (
        echo MySQL is not running and XAMPP was not found at C:\xampp.
        echo Start MySQL yourself, then run this again.
        pause
        exit /b 1
    )
) else (
    echo MySQL is already running.
)

rem -- 2. Is the port free? ----------------------------------------------
netstat -ano | findstr /R /C:":8000 .*LISTENING" >nul
if not errorlevel 1 (
    echo Something is already running on port 8000 - opening it in the browser.
    start "" "http://127.0.0.1:8000"
    exit /b 0
)

rem -- 3. Browser, then the server ---------------------------------------
start "" cmd /c "timeout /t 2 /nobreak >nul & start http://127.0.0.1:8000"

echo.
echo  System running at  http://127.0.0.1:8000
echo  Keep this window open. Close it or press Ctrl+C to stop.
echo.
"%PHP%" -S 127.0.0.1:8000 -t public dev-server.php

echo.
echo The PHP server stopped. If that was not you, read the message above.
pause

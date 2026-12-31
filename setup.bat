@echo off
setlocal
cd /d "%~dp0"

set "PORT=%~1"
if "%PORT%"=="" set "PORT=8080"

echo.
echo ========================================
echo  Serendib Gallery - Local Setup
echo ========================================
echo.

where php >nul 2>&1
if %errorlevel% equ 0 (
    set "PHP_EXE=php"
) else if exist "%ProgramFiles%\PHP\php.exe" (
    set "PHP_EXE=%ProgramFiles%\PHP\php.exe"
) else if exist "C:\php\php.exe" (
    set "PHP_EXE=C:\php\php.exe"
) else if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
) else (
    echo PHP not found. Please install PHP 8.1+ with pdo_sqlite and fileinfo enabled.
    pause
    exit /b 1
)

echo Preparing the SQLite database...
"%PHP_EXE%" setup_db.php
if errorlevel 1 (
    echo ERROR: Database setup failed.
    pause
    exit /b 1
)

echo.
echo Starting Serendib Gallery at http://127.0.0.1:%PORT%
echo Demo login: demo@example.com / demo123
echo Press Ctrl+C to stop.
echo.
"%PHP_EXE%" -S 127.0.0.1:%PORT% -t "%~dp0" "%~dp0router.php"
pause

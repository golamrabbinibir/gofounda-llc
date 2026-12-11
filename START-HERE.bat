@echo off
setlocal
title GoFounda - Local Setup
cd /d "%~dp0"
echo ============================================
echo  GoFounda - USA LLC and Business Bank
echo ============================================

rem --- find PHP
set "PHPEXE="
where php >nul 2>nul && set "PHPEXE=php"
if not defined PHPEXE for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHPEXE=%%D\php.exe"
if not defined PHPEXE if exist "C:\xampp\php\php.exe" set "PHPEXE=C:\xampp\php\php.exe"
if not defined PHPEXE goto nophp
"%PHPEXE%" -r "exit(PHP_VERSION_ID>=80300?0:1);"
if errorlevel 1 goto oldphp
echo [1/5] PHP found: %PHPEXE%

rem --- composer
if not exist composer.phar (
  echo [2/5] Downloading Composer...
  powershell -NoProfile -Command "[Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; Invoke-WebRequest https://getcomposer.org/download/latest-stable/composer.phar -OutFile composer.phar"
  if errorlevel 1 goto fail
)
if exist vendor\autoload.php (
  echo [3/5] Packages already installed - skipping.
) else (
  echo [3/5] Installing packages ^(a few minutes^)...
  "%PHPEXE%" -d extension=zip composer.phar install --no-interaction
  if errorlevel 1 goto fail
)

rem --- app setup
if not exist .env copy .env.example .env >nul
powershell -NoProfile -Command "(Get-Content .env) -replace 'PayySite LLC','GoFounda' | Set-Content .env" >nul 2>&1
"%PHPEXE%" artisan key:generate --force
if not exist database\database.sqlite type nul > database\database.sqlite
echo [4/5] Updating database...
"%PHPEXE%" artisan optimize:clear >nul 2>nul
"%PHPEXE%" artisan migrate --seed --force
if errorlevel 1 goto fail
"%PHPEXE%" artisan storage:link >nul 2>nul

echo [5/5] Starting website...
echo.
echo   Website : http://localhost:8001
echo   Admin   : http://localhost:8001/admin   (admin@example.com / Admin@12345)
echo   Client  : client@example.com / Client@12345
echo.
echo Keep this window open. Close it to stop this website.
start "" http://localhost:8001
"%PHPEXE%" artisan serve --host=0.0.0.0 --port=8001
goto end

:nophp
echo.
echo PHP was not found. Install Laragon (Full) from https://laragon.org/download , start it, then run this file again.
goto end
:oldphp
echo.
echo Your PHP is older than 8.3. Install the latest Laragon (Full) from https://laragon.org/download and run this file again.
goto end
:fail
echo.
echo Something failed. Take a screenshot of the red/error text above and send it to Claude.
:end
pause

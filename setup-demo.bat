@echo off
setlocal enabledelayedexpansion
chcp 65001 >nul

echo ============================================================
echo   منصة الإصدار الآلي للوثائق الرسمية - إعداد بيئة العرض الأكاديمي
echo   e-issuance Academic Defense Demo Setup (Windows + XAMPP)
echo ============================================================
echo.

where php >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP is not on PATH. Add C:\xampp\php to PATH and retry.
    exit /b 1
)

where composer >nul 2>nul
if errorlevel 1 (
    echo [ERROR] Composer is not on PATH.
    exit /b 1
)

where npm >nul 2>nul
if errorlevel 1 (
    echo [ERROR] Node.js / npm is not on PATH.
    exit /b 1
)

if not exist ".env" (
    echo [1/6] Creating .env from .env.example ...
    copy ".env.example" ".env" >nul
    php artisan key:generate --force
) else (
    echo [1/6] .env already exists - preserving existing configuration.
)

echo [2/6] Installing PHP dependencies ...
call composer install --no-interaction --prefer-dist
if errorlevel 1 exit /b 1

echo [3/6] Installing frontend packages and building Vite assets ...
call npm ci
if errorlevel 1 exit /b 1
call npm run build
if errorlevel 1 exit /b 1

echo [4/6] Running database migrations ...
php artisan migrate --force
if errorlevel 1 (
    echo [ERROR] Migration failed. Ensure XAMPP MySQL/MariaDB is running and DB exists.
    exit /b 1
)

echo [5/6] Seeding academic demo accounts and verifiable documents ...
php artisan db:seed --class=DemoDataSeeder --force
if errorlevel 1 exit /b 1

echo [6/6] Linking storage and clearing caches ...
php artisan storage:link 2>nul
php artisan optimize:clear

echo.
echo ============================================================
echo   Setup Complete! Demo Accounts:
echo   - Admin   : demo_admin@e-issuance.local   / DemoAdmin123!
echo   - Employee: demo_employee@e-issuance.local / DemoEmp123!
echo   - Citizen : demo_citizen@e-issuance.local  / DemoCitizen123!
echo   - Postal  : demo_postal                    / DemoPostal123!
echo ============================================================
echo.
echo Starting local server on http://127.0.0.1:8000 ...
php -d variables_order=EGPCS -S 127.0.0.1:8000 server.php

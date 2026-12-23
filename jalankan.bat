@echo off
rem Menjalankan EduClass di Windows. Klik dua kali, atau: jalankan.bat 0.0.0.0
cd /d "%~dp0"
php -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);" >nul 2>nul
if errorlevel 1 (
  echo EduClass butuh PHP 8.3 atau lebih baru di PATH. Cara termudah: pasang Laravel Herd dari herd.laravel.com
  pause
  exit /b 1
)
rem Folder vendor tidak ikut di GitHub, jadi dipasang di sini saat pertama kali.
if not exist vendor\autoload.php call composer install
if not exist vendor\autoload.php (
  echo Pasang Composer dulu dari getcomposer.org, lalu jalankan lagi.
  pause
  exit /b 1
)
if not exist .env php artisan educlass:install --demo
set HOST=%1
if "%HOST%"=="" set HOST=127.0.0.1
echo Buka http://%HOST%:8000  (Ctrl+C untuk berhenti)
cd public
php -d upload_max_filesize=12M -d post_max_size=64M -S %HOST%:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
pause

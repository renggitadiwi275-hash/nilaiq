@echo off
setlocal EnableExtensions
title NILAIQ - Server
cd /d "%~dp0"
rem ---- Cari PHP 8.1+ (Laragon diutamakan karena PHP XAMPP lama) dan Composer
set "PHP="
for /d %%D in ("C:\laragon\bin\php\php-8*" "D:\laragon\bin\php\php-8*") do if exist "%%~D\php.exe" set "PHP=%%~D\php.exe"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP set "PHP=php"
set "COMPOSER_PHAR="
for %%F in ("C:\laragon\bin\composer\composer.phar" "D:\laragon\bin\composer\composer.phar" "%~dp0composer.phar") do if exist "%%~F" set "COMPOSER_PHAR=%%~F"

echo NILAIQ berjalan di http://127.0.0.1:8000  (tutup jendela ini untuk berhenti)
echo PHP: %PHP%
start "" http://127.0.0.1:8000
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
pause

@echo off
setlocal EnableExtensions
title NILAIQ - Setup
cd /d "%~dp0"
set "LOG=%~dp0setup-log.txt"
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
if not exist "%MYSQL%" set "MYSQL=mysql"
rem ---- Cari PHP 8.1+ (Laragon diutamakan karena PHP XAMPP lama) dan Composer
set "PHP="
for /d %%D in ("C:\laragon\bin\php\php-8*" "D:\laragon\bin\php\php-8*") do if exist "%%~D\php.exe" set "PHP=%%~D\php.exe"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP set "PHP=php"
set "COMPOSER_PHAR="
for %%F in ("C:\laragon\bin\composer\composer.phar" "D:\laragon\bin\composer\composer.phar" "%~dp0composer.phar") do if exist "%%~F" set "COMPOSER_PHAR=%%~F"

echo ================================================== > "%LOG%"
echo  NILAIQ setup  %DATE% %TIME% >> "%LOG%"
echo  PHP      : %PHP% >> "%LOG%"
echo  Composer : %COMPOSER_PHAR% >> "%LOG%"
echo ================================================== >> "%LOG%"

echo.
echo   NILAIQ - Beyond Grades, Towards Growth.
echo   Menyiapkan aplikasi... log lengkap: setup-log.txt
echo   PHP: %PHP%
echo.

echo [1/7] Memeriksa PHP (minimal 8.1)...
echo [1/7] PHP >> "%LOG%"
"%PHP%" -v >> "%LOG%" 2>&1
if errorlevel 1 goto :nophp
"%PHP%" -r "exit(version_compare(PHP_VERSION, '8.1.0', '<') ? 1 : 0);"
if errorlevel 1 goto :oldphp
"%PHP%" -r "echo 'EXT: '.implode(',', get_loaded_extensions()).PHP_EOL;" >> "%LOG%" 2>&1

echo [2/7] Memeriksa Composer...
echo [2/7] Composer >> "%LOG%"
if not defined COMPOSER_PHAR goto :nocomposer
"%PHP%" "%COMPOSER_PHAR%" --version >> "%LOG%" 2>&1
if errorlevel 1 goto :nocomposer

echo [3/7] Memeriksa MySQL dan membuat database nilaiq...
echo [3/7] MySQL >> "%LOG%"
"%MYSQL%" -u root -e "SELECT VERSION();" >> "%LOG%" 2>&1
if errorlevel 1 goto :nomysql
"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS nilaiq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >> "%LOG%" 2>&1

echo [4/7] Menyiapkan file .env...
echo [4/7] .env >> "%LOG%"
if not exist ".env" copy ".env.example" ".env" >> "%LOG%" 2>&1

echo [5/7] composer install (beberapa menit, butuh internet)...
echo [5/7] composer install >> "%LOG%"
"%PHP%" "%COMPOSER_PHAR%" install --no-interaction --prefer-dist --no-progress >> "%LOG%" 2>&1
if errorlevel 1 goto :fail

echo [6/7] Membuat APP_KEY...
echo [6/7] key >> "%LOG%"
findstr /r /c:"^APP_KEY=base64" ".env" >nul 2>&1
if errorlevel 1 "%PHP%" artisan key:generate --force >> "%LOG%" 2>&1

echo [7/7] Migrasi database + data demo...
echo [7/7] migrate --seed >> "%LOG%"
"%PHP%" artisan migrate --seed --force >> "%LOG%" 2>&1
if errorlevel 1 goto :fail
"%PHP%" artisan --version >> "%LOG%" 2>&1
"%PHP%" artisan route:list --except-vendor >> "%LOG%" 2>&1

echo SETUP_OK >> "%LOG%"
echo.
echo   Setup selesai! Server berjalan di http://127.0.0.1:8000
echo   (biarkan jendela ini terbuka; tutup untuk menghentikan server)
echo   Kata sandi admin awal tercatat di setup-log.txt bila ADMIN_PASSWORD kosong.
echo.
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
goto :end

:nophp
echo GAGAL: PHP tidak ditemukan >> "%LOG%"
echo   PHP tidak ditemukan.
goto :end
:oldphp
echo GAGAL: PHP terlalu lama, butuh 8.1+ >> "%LOG%"
echo   Versi PHP terlalu lama. Laravel 10+ membutuhkan PHP 8.1 atau lebih baru.
goto :end
:nocomposer
echo GAGAL: Composer tidak ditemukan >> "%LOG%"
echo   Composer tidak ditemukan (cari di laragon\bin\composer atau letakkan composer.phar di folder ini).
goto :end
:nomysql
echo GAGAL: MySQL tidak dapat dihubungi >> "%LOG%"
echo   MySQL belum berjalan. Klik Start pada MySQL di XAMPP Control Panel, lalu jalankan ulang.
goto :end
:fail
echo GAGAL: lihat pesan di atas >> "%LOG%"
echo   Terjadi kesalahan. Lihat detail di setup-log.txt
:end
echo.
pause

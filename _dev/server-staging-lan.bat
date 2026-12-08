@echo off
title NILAIQ STAGING (Laragon 3) - jaringan lokal port 8002
cd /d "%~dp0.."
set "PHP=D:\laragon3\bin\php\php-8.3.37-Win32-vs16-x64\php.exe"
echo.
echo Tutup dulu jendela server-staging-8002 yang lama (kalau masih terbuka).
echo.
echo Buka salah satu alamat ini di LAPTOP dan HP (harus satu Wi-Fi):
powershell -NoProfile -Command "Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' } | ForEach-Object { '   http://' + $_.IPAddress + ':8002' }"
echo.
echo QR Code otomatis memakai alamat yang dipakai untuk membuka aplikasi.
echo Jika Windows bertanya soal firewall untuk php.exe, pilih Allow (Private network).
echo Tutup jendela ini untuk menghentikan server.
echo.
"%PHP%" artisan serve --host=0.0.0.0 --port=8002

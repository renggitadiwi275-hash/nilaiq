@echo off
title NILAIQ STAGING (Laragon 3) - http://127.0.0.1:8001
cd /d "%~dp0.."
set "PHP=D:\laragon3\bin\php\php-8.3.37-Win32-vs16-x64\php.exe"
echo NILAIQ STAGING (Laragon 3) berjalan di http://127.0.0.1:8001  (tutup jendela ini untuk berhenti)
"%PHP%" artisan serve --host=127.0.0.1 --port=8001

@echo off
setlocal EnableExtensions EnableDelayedExpansion
title NILAIQ - Tahap 1: unggah source code ke GitHub
cd /d "%~dp0"
set "GIT=D:\laragon3\bin\git\bin\git.exe"
if not exist "%GIT%" set "GIT=git"
set "AKUN=renggitadiwi275-hash"
set "REPO=nilaiq"

echo ================================================================
echo   NILAIQ - Tahap 1: unggah source code ke GitHub
echo   Folder proyek: %CD%
echo   Tujuan: https://github.com/%AKUN%/%REPO%
echo ================================================================
echo.
echo Tekan Ctrl+C untuk batal, atau
pause
echo.

echo [1/6] Mengizinkan Git bekerja di folder ini
"%GIT%" config --global --add safe.directory D:/laragon3/www/nilaiq-staging
"%GIT%" config --global --add safe.directory D:/laragon3/www
echo      selesai
echo.

echo [2/6] Membuat repository DI FOLDER PROYEK
if exist ".git" ("%GIT%" rev-parse --is-inside-work-tree >nul 2>&1 && echo      sudah ada) else ("%GIT%" init -b main)
if not exist ".git" (
  echo      GAGAL: repository tidak terbentuk di folder proyek.
  pause
  exit /b 1
)
for /f "delims=" %%t in ('"%GIT%" rev-parse --show-toplevel') do set "TOP=%%t"
echo      repository aktif: !TOP!
echo !TOP! | findstr /i /c:"nilaiq-staging" >nul
if errorlevel 1 (
  echo      GAGAL: Git masih memakai repository di luar folder proyek.
  pause
  exit /b 1
)
echo.

echo [3/6] Identitas commit
"%GIT%" config user.name "Renggita Diwi Rahmanda"
"%GIT%" config user.email "renggitadiwi275@gmail.com"
echo      Renggita Diwi Rahmanda
echo.

echo [4/6] Memilih berkas dan memeriksa keamanan
"%GIT%" add -A
set "AMAN=1"
"%GIT%" ls-files --error-unmatch .env >nul 2>&1
if not errorlevel 1 (echo      BAHAYA: .env ikut terpilih & set "AMAN=0") else (echo      aman: .env tidak ikut)
"%GIT%" ls-files --error-unmatch docs/testing-accounts.local.md >nul 2>&1
if not errorlevel 1 (echo      BAHAYA: daftar kata sandi ikut terpilih & set "AMAN=0") else (echo      aman: daftar kata sandi tidak ikut)
"%GIT%" ls-files > "%TEMP%\nq-files.txt"
findstr /b /i /c:"vendor/" "%TEMP%\nq-files.txt" >nul
if not errorlevel 1 (echo      BAHAYA: folder vendor ikut terpilih & set "AMAN=0") else (echo      aman: vendor tidak ikut)
findstr /i /c:"vendor.zip" "%TEMP%\nq-files.txt" >nul
if not errorlevel 1 (echo      BAHAYA: vendor.zip ikut terpilih & set "AMAN=0") else (echo      aman: vendor.zip tidak ikut)
findstr /i /c:"_backups" "%TEMP%\nq-files.txt" >nul
if not errorlevel 1 (echo      BAHAYA: folder backup ikut terpilih & set "AMAN=0") else (echo      aman: _backups tidak ikut)
findstr /i /c:"nilaiq_lama" "%TEMP%\nq-files.txt" >nul
if not errorlevel 1 (echo      BAHAYA: proyek lain ikut terpilih & set "AMAN=0") else (echo      aman: hanya folder proyek ini)
powershell -NoProfile -Command "$f=@(Get-Content '%TEMP%\nq-files.txt'); $b=0; foreach($x in $f){ if(Test-Path -LiteralPath $x){ $b += (Get-Item -LiteralPath $x).Length } }; '     {0} berkas, {1:N1} MB' -f $f.Count, ($b/1MB)"
del "%TEMP%\nq-files.txt" >nul 2>&1
if "!AMAN!"=="0" (
  echo.
  echo   DIHENTIKAN. Ada berkas rahasia yang ikut terpilih. Beri tahu Claude.
  pause
  exit /b 1
)
echo.

echo [5/6] Menyimpan commit
"%GIT%" commit -m "NILAIQ: sistem informasi penilaian hasil belajar SMK"
"%GIT%" log --oneline -1
echo.

echo [6/6] Mengunggah ke GitHub
echo      Akan muncul jendela login GitHub. Pilih "Sign in with your browser".
echo      Claude tidak melihat kata sandi itu.
echo.
"%GIT%" remote remove origin >nul 2>&1
"%GIT%" remote add origin https://github.com/%AKUN%/%REPO%.git
"%GIT%" branch -M main
"%GIT%" push -u origin main
set "HASIL=%errorlevel%"
echo.
echo ================================================================
if "%HASIL%"=="0" (
  echo   BERHASIL. Source code sudah ada di:
  echo   https://github.com/%AKUN%/%REPO%
) else (
  echo   GAGAL mengunggah. Salin pesan di atas dan kirim ke Claude.
)
echo ================================================================
echo.
pause

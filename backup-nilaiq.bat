@echo off
setlocal EnableExtensions EnableDelayedExpansion
title NILAIQ - Backup + Salinan Staging
cd /d "%~dp0"
set "PROJ=%~dp0"
if "%PROJ:~-1%"=="\" set "PROJ=%PROJ:~0,-1%"

rem ======================================================================
rem  BAGIAN A : BACKUP LENGKAP (file proyek + database MySQL)
rem  Tidak ada file/database asli yang dihapus, ditimpa, atau di-reset.
rem  BAGIAN B : salinan staging (folder + database terpisah) untuk uji coba
rem ======================================================================

for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "TS=%%i"
if not defined TS set "TS=manual"
set "BKROOT=D:\backup"
set "BK=%BKROOT%\nilaiq_sebelum_revisi_%TS%"
set "LOG=%PROJ%\backup-log.txt"
set "STG=D:\laragon2\www\nilaiq-staging"

> "%LOG%" echo ==================================================
>>"%LOG%" echo  BACKUP NILAIQ  %DATE% %TIME%
>>"%LOG%" echo  Proyek : %PROJ%
>>"%LOG%" echo  Tujuan : %BK%
>>"%LOG%" echo ==================================================

echo.
echo   NILAIQ - membuat backup lengkap. Jangan tutup jendela ini.
echo   Tujuan: %BK%
echo.

rem ---- Baca pengaturan database dari .env
set "DB_HOST=127.0.0.1"
set "DB_PORT=3306"
set "DB_DATABASE=nilaiq"
set "DB_USERNAME=root"
set "DB_PASSWORD="
if exist "%PROJ%\.env" (
  for /f "usebackq eol=# tokens=1,* delims==" %%a in ("%PROJ%\.env") do (
    if /i "%%a"=="DB_HOST" set "DB_HOST=%%~b"
    if /i "%%a"=="DB_PORT" set "DB_PORT=%%~b"
    if /i "%%a"=="DB_DATABASE" set "DB_DATABASE=%%~b"
    if /i "%%a"=="DB_USERNAME" set "DB_USERNAME=%%~b"
    if /i "%%a"=="DB_PASSWORD" set "DB_PASSWORD=%%~b"
  )
)
if defined DB_PASSWORD set "MYSQL_PWD=%DB_PASSWORD%"
>>"%LOG%" echo DB: host=%DB_HOST% port=%DB_PORT% database=%DB_DATABASE% user=%DB_USERNAME%

rem ---- Cari klien MySQL (Laragon2 diutamakan karena database nilaiq ada di sana)
set "MYSQLBIN="
for /d %%d in ("D:\laragon2\bin\mysql\mysql-*") do if not defined MYSQLBIN if exist "%%~d\bin\mysqldump.exe" set "MYSQLBIN=%%~d\bin"
for /d %%d in ("D:\laragon\bin\mysql\mysql-*" "C:\laragon\bin\mysql\mysql-*") do if not defined MYSQLBIN if exist "%%~d\bin\mysqldump.exe" set "MYSQLBIN=%%~d\bin"
if not defined MYSQLBIN if exist "C:\xampp\mysql\bin\mysqldump.exe" set "MYSQLBIN=C:\xampp\mysql\bin"
if not defined MYSQLBIN (
  >>"%LOG%" echo [GAGAL] mysqldump.exe tidak ditemukan
  goto :fail
)
set "MYSQL="%MYSQLBIN%\mysql.exe" -h%DB_HOST% -P%DB_PORT% -u%DB_USERNAME% --default-character-set=utf8mb4"
>>"%LOG%" echo Klien MySQL: %MYSQLBIN%

echo [A1] Memeriksa server MySQL...
>>"%LOG%" echo.
>>"%LOG%" echo [A1] Server MySQL
%MYSQL% -N -e "SELECT CONCAT('versi=',VERSION(),' datadir=',@@datadir,' port=',@@port); SELECT CONCAT('jumlah_tabel=',COUNT(*)) FROM information_schema.tables WHERE table_schema='%DB_DATABASE%';" >>"%LOG%" 2>&1
if errorlevel 1 (
  >>"%LOG%" echo [GAGAL] MySQL tidak bisa dihubungi. Jalankan MySQL di Laragon lalu ulangi.
  goto :fail
)

mkdir "%BK%" 2>nul
mkdir "%BK%\database" 2>nul
if not exist "%BK%\database" (
  >>"%LOG%" echo [GAGAL] tidak bisa membuat folder backup %BK%
  goto :fail
)

echo [A2] Menghitung isi setiap tabel...
>>"%LOG%" echo.
>>"%LOG%" echo [A2] Jumlah baris per tabel (database asli)
%MYSQL% -N -e "SET SESSION group_concat_max_len=1000000; SELECT CONCAT(GROUP_CONCAT(CONCAT('SELECT ''', table_name, ''' AS tabel, COUNT(*) AS jumlah FROM `', table_name, '`') ORDER BY table_name SEPARATOR ' UNION ALL '), ';') FROM information_schema.tables WHERE table_schema='%DB_DATABASE%' AND table_type='BASE TABLE';" > "%BK%\database\hitung-baris.sql" 2>>"%LOG%"
%MYSQL% -N %DB_DATABASE% < "%BK%\database\hitung-baris.sql" > "%BK%\database\jumlah-baris-asli.txt" 2>>"%LOG%"
type "%BK%\database\jumlah-baris-asli.txt" >>"%LOG%"

echo [A3] Mengekspor database %DB_DATABASE% (mysqldump)...
>>"%LOG%" echo.
>>"%LOG%" echo [A3] mysqldump
"%MYSQLBIN%\mysqldump.exe" -h%DB_HOST% -P%DB_PORT% -u%DB_USERNAME% --default-character-set=utf8mb4 --single-transaction --quick --routines --triggers --events --hex-blob --set-gtid-purged=OFF --no-tablespaces --result-file="%BK%\database\%DB_DATABASE%.sql" %DB_DATABASE% >>"%LOG%" 2>&1
if errorlevel 1 (
  >>"%LOG%" echo [GAGAL] mysqldump gagal
  goto :fail
)
findstr /c:"-- Dump completed" "%BK%\database\%DB_DATABASE%.sql" >nul
if errorlevel 1 (
  >>"%LOG%" echo [GAGAL] file dump tidak lengkap
  goto :fail
)
for %%F in ("%BK%\database\%DB_DATABASE%.sql") do set "DUMPSIZE=%%~zF"
for /f %%n in ('findstr /b /c:"CREATE TABLE" "%BK%\database\%DB_DATABASE%.sql" ^| find /c /v ""') do set "DUMPTABLES=%%n"
>>"%LOG%" echo dump=%BK%\database\%DB_DATABASE%.sql ukuran=%DUMPSIZE% byte, CREATE TABLE=%DUMPTABLES%

echo [A4] Menyalin seluruh folder proyek (termasuk vendor, .env, storage, uploads)...
>>"%LOG%" echo.
>>"%LOG%" echo [A4] Salin folder proyek
robocopy "%PROJ%" "%BK%\nilaiq" /E /COPY:DAT /DCOPY:T /R:1 /W:1 /XJ /NFL /NDL /NP /LOG:"%BK%\robocopy-log.txt" >nul
set "RC=%ERRORLEVEL%"
>>"%LOG%" echo robocopy exit=%RC% (0-7 = berhasil)
if %RC% GEQ 8 (
  >>"%LOG%" echo [GAGAL] robocopy gagal, lihat %BK%\robocopy-log.txt
  goto :fail
)
for /f %%n in ('dir /s /b /a-d "%PROJ%" ^| find /c /v ""') do set "SRCN=%%n"
for /f %%n in ('dir /s /b /a-d "%BK%\nilaiq" ^| find /c /v ""') do set "DSTN=%%n"
>>"%LOG%" echo jumlah file asli=%SRCN% backup=%DSTN%
if not "%SRCN%"=="%DSTN%" (
  >>"%LOG%" echo [PERINGATAN] jumlah file berbeda
)
if not exist "%BK%\nilaiq\.env" (
  >>"%LOG%" echo [GAGAL] .env tidak ikut tersalin
  goto :fail
)

> "%BK%\CARA-MEMULIHKAN.txt" echo BACKUP NILAIQ %TS% (dibuat sebelum revisi Master Prompt Final)
>>"%BK%\CARA-MEMULIHKAN.txt" echo.
>>"%BK%\CARA-MEMULIHKAN.txt" echo Isi:
>>"%BK%\CARA-MEMULIHKAN.txt" echo   nilaiq\                      salinan utuh D:\laragon2\www\nilaiq (kode, vendor, .env, storage, uploads)
>>"%BK%\CARA-MEMULIHKAN.txt" echo   database\%DB_DATABASE%.sql          ekspor lengkap database %DB_DATABASE% (struktur + data)
>>"%BK%\CARA-MEMULIHKAN.txt" echo   database\jumlah-baris-asli.txt jumlah baris setiap tabel saat backup dibuat
>>"%BK%\CARA-MEMULIHKAN.txt" echo.
>>"%BK%\CARA-MEMULIHKAN.txt" echo Memulihkan file : salin folder nilaiq\ kembali ke D:\laragon2\www\nilaiq
>>"%BK%\CARA-MEMULIHKAN.txt" echo Memulihkan data : buat database kosong, lalu jalankan
>>"%BK%\CARA-MEMULIHKAN.txt" echo   "%MYSQLBIN%\mysql.exe" -u root NAMA_DATABASE ^< database\%DB_DATABASE%.sql
>>"%BK%\CARA-MEMULIHKAN.txt" echo   (bisa juga lewat HeidiSQL: File ^> Run SQL file)

>>"%LOG%" echo.
>>"%LOG%" echo BACKUP_OK %BK%
echo   Backup selesai: %BK%

rem ======================================================================
rem  BAGIAN B : salinan staging untuk mengerjakan dan menguji perubahan
rem ======================================================================
echo [B1] Membuat folder staging %STG% ...
>>"%LOG%" echo.
>>"%LOG%" echo [B1] Folder staging %STG%
if exist "%STG%\artisan" (
  >>"%LOG%" echo folder staging sudah ada - tidak disalin ulang
) else (
  robocopy "%BK%\nilaiq" "%STG%" /E /COPY:DAT /DCOPY:T /R:1 /W:1 /XJ /NFL /NDL /NP /XF backup-log.txt setup-log.txt /LOG:"%BK%\robocopy-staging-log.txt" >nul
  >>"%LOG%" echo robocopy staging exit=!ERRORLEVEL!
)
if not exist "%STG%\artisan" (
  >>"%LOG%" echo [GAGAL] folder staging tidak terbentuk
  goto :fail
)

set "STGDB=%DB_DATABASE%_staging"
echo [B2] Membuat database terpisah %STGDB% dari hasil backup...
>>"%LOG%" echo.
>>"%LOG%" echo [B2] Database staging %STGDB%
set "STGEXISTS=0"
%MYSQL% -N -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='%STGDB%';" > "%BK%\database\cek-staging.txt" 2>>"%LOG%"
set /p STGEXISTS=<"%BK%\database\cek-staging.txt"
if "%STGEXISTS%"=="1" (
  >>"%LOG%" echo database %STGDB% sudah ada - tidak ditimpa
) else (
  %MYSQL% -e "CREATE DATABASE `%STGDB%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >>"%LOG%" 2>&1
  %MYSQL% %STGDB% < "%BK%\database\%DB_DATABASE%.sql" >>"%LOG%" 2>&1
  >>"%LOG%" echo impor dump exit=!ERRORLEVEL!
)
%MYSQL% -N %STGDB% < "%BK%\database\hitung-baris.sql" > "%BK%\database\jumlah-baris-staging.txt" 2>>"%LOG%"
fc "%BK%\database\jumlah-baris-asli.txt" "%BK%\database\jumlah-baris-staging.txt" >nul
if errorlevel 1 (
  >>"%LOG%" echo [PERINGATAN] isi database staging berbeda dengan asli:
  type "%BK%\database\jumlah-baris-staging.txt" >>"%LOG%"
) else (
  >>"%LOG%" echo RESTORE_TEST_OK - dump berhasil dipulihkan, jumlah baris semua tabel identik
)

echo [B3] Mengarahkan .env staging ke database %STGDB% ...
>>"%LOG%" echo.
>>"%LOG%" echo [B3] .env staging
powershell -NoProfile -Command "$p='%STG%\.env'; $c=[IO.File]::ReadAllLines($p); $c=$c -replace '^DB_DATABASE=.*','DB_DATABASE=%STGDB%' -replace '^APP_URL=.*','APP_URL=http://127.0.0.1:8001'; if(-not ($c -match '^SESSION_COOKIE=')){ $c += 'SESSION_COOKIE=nilaiq_staging_session' }; [IO.File]::WriteAllLines($p, [string[]]$c)" >>"%LOG%" 2>&1
findstr /b /c:"DB_DATABASE=" "%STG%\.env" >>"%LOG%"
findstr /b /c:"APP_URL=" "%STG%\.env" >>"%LOG%"

set "PHPEXE="
for /d %%d in ("D:\laragon2\bin\php\php-8*" "D:\laragon\bin\php\php-8*" "C:\laragon\bin\php\php-8*") do (
  if not defined PHPEXE if exist "%%~d\php.exe" (
    "%%~d\php.exe" -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);" >nul 2>&1
    if not errorlevel 1 set "PHPEXE=%%~d\php.exe"
  )
)
>>"%LOG%" echo PHP untuk Laravel 12: %PHPEXE%
if defined PHPEXE (
  pushd "%STG%"
  "%PHPEXE%" artisan config:clear >>"%LOG%" 2>&1
  "%PHPEXE%" artisan view:clear >>"%LOG%" 2>&1
  "%PHPEXE%" artisan --version >>"%LOG%" 2>&1
  "%PHPEXE%" artisan migrate:status >>"%LOG%" 2>&1
  popd
)

>>"%LOG%" echo.
>>"%LOG%" echo STAGING_OK %STG% database=%STGDB%
copy /y "%LOG%" "%BK%\backup-log.txt" >nul
echo.
echo   Selesai. Backup: %BK%
echo   Staging: %STG%  (database %STGDB%)
timeout /t 8 >nul
goto :eof

:fail
>>"%LOG%" echo BACKUP_GAGAL
echo.
echo   Backup GAGAL - lihat backup-log.txt di folder proyek.
pause

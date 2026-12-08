@echo off
setlocal EnableExtensions
set "GIT=D:\laragon3\bin\git\bin\git.exe"
if not exist "%GIT%" set "GIT=git"
cd /d "D:\laragon3\www\nilaiq-staging"
echo == Folder kerja
cd
echo.
echo == Siapkan repository Git (tidak mengubah file proyek)
if exist ".git" (echo repo sudah ada) else ("%GIT%" init -b main)
"%GIT%" add -A
echo.
echo == PEMERIKSAAN KEAMANAN - berkas rahasia TIDAK boleh ikut
"%GIT%" ls-files --error-unmatch .env >nul 2>&1 && echo BAHAYA: .env ikut masuk || echo aman: .env tidak ikut
"%GIT%" ls-files --error-unmatch docs/testing-accounts.local.md >nul 2>&1 && echo BAHAYA: daftar sandi ikut masuk || echo aman: docs/testing-accounts.local.md tidak ikut
"%GIT%" ls-files | findstr /i /c:"vendor/" >nul && echo BAHAYA: folder vendor ikut masuk || echo aman: vendor tidak ikut
"%GIT%" ls-files | findstr /i /c:"_backups" >nul && echo BAHAYA: folder backup ikut masuk || echo aman: _backups tidak ikut
"%GIT%" ls-files | findstr /i /c:"vendor.zip" >nul && echo BAHAYA: vendor.zip ikut masuk || echo aman: vendor.zip tidak ikut
echo.
echo == Jumlah berkas yang akan diunggah
"%GIT%" ls-files ^| find /c /v ""
echo == Ukuran total berkas tersebut (MB)
powershell -NoProfile -Command "$t=0; & '%GIT%' ls-files | ForEach-Object { if (Test-Path -LiteralPath $_) { $t += (Get-Item -LiteralPath $_).Length } }; '{0:N1} MB' -f ($t/1MB)"
echo.
echo == Berkas terbesar (10 teratas)
powershell -NoProfile -Command "& '%GIT%' ls-files | Where-Object { Test-Path -LiteralPath $_ } | ForEach-Object { [pscustomobject]@{ KB = [math]::Round((Get-Item -LiteralPath $_).Length/1KB); F = $_ } } | Sort-Object KB -Descending | Select-Object -First 10 | ForEach-Object { '{0,8} KB  {1}' -f $_.KB, $_.F }"
echo.
echo == Belum di-commit. Menunggu nama dan email GitHub Anda.

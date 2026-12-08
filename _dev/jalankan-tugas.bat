@echo off
title NILAIQ staging (Laragon 3) - tugas
cd /d "%~dp0.."
echo Menjalankan tugas staging Laragon 3... jendela ini akan tertutup sendiri.
call "%~dp0tugas-isi.bat" > "%~dp0hasil-git.txt" 2>&1
echo SELESAI %DATE% %TIME% >> "%~dp0hasil-git.txt"

@echo off
setlocal EnableDelayedExpansion
title NusaERP - Installer
cd /d "%~dp0"
echo ============================================================
echo   NusaERP - Pemasangan Otomatis
echo ============================================================
echo.

set "PHP="
call :try php
if not defined PHP call :try "C:\xampp\php\php.exe"
if not defined PHP for /f "delims=" %%D in ('dir /b /ad /o-n "C:\laragon\bin\php\php-*" 2^>nul') do if not defined PHP call :try "C:\laragon\bin\php\%%D\php.exe"

if not defined PHP (
    echo [GAGAL] PHP 8.5 atau lebih baru tidak ditemukan.
    echo Pasang XAMPP / Laragon dengan PHP 8.5, lalu jalankan file ini lagi.
    echo Lihat panduan PDF, Bab 3 - 5.
    pause
    exit /b 1
)

echo PHP ditemukan: %PHP%
echo.
echo PERHATIAN: database akan DIBUAT ULANG dan diisi data contoh.
echo Semua data lama pada database tersebut akan dihapus.
set /p OK=Lanjutkan? (y/n):
if /i not "%OK%"=="y" exit /b 0

echo.
set /p CLEAN=Pakai database bersih tanpa data contoh? (y = bersih, n = dengan data contoh):
if /i "%CLEAN%"=="y" (
    "%PHP%" artisan app:install --clean
) else (
    "%PHP%" artisan app:install
)
echo.
if errorlevel 1 (
    echo [GAGAL] Pemasangan tidak berhasil. Pastikan MySQL sudah menyala.
) else (
    echo Pemasangan selesai. Buka: http://localhost/erp-enterprise
    echo Atau jalankan start.bat untuk server bawaan.
)
pause
exit /b 0

:try
%~1 -r "exit(PHP_VERSION_ID>=80500?0:1);" >nul 2>nul
if not errorlevel 1 set "PHP=%~1"
exit /b 0

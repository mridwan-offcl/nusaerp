@echo off
setlocal
title NusaERP - Server
cd /d "%~dp0"
set "PHP="
call :try php
if not defined PHP call :try "C:\xampp\php\php.exe"
if not defined PHP for /f "delims=" %%D in ('dir /b /ad /o-n "C:\laragon\bin\php\php-*" 2^>nul') do if not defined PHP call :try "C:\laragon\bin\php\%%D\php.exe"
if not defined PHP (
    echo PHP 8.5 atau lebih baru tidak ditemukan. Lihat panduan PDF.
    pause
    exit /b 1
)
echo Server berjalan di http://127.0.0.1:8000  (tekan Ctrl+C untuk berhenti)
echo Pastikan MySQL sudah menyala.
start "" http://127.0.0.1:8000
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
exit /b 0

:try
%~1 -r "exit(PHP_VERSION_ID>=80500?0:1);" >nul 2>nul
if not errorlevel 1 set "PHP=%~1"
exit /b 0

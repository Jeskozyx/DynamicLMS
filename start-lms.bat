@echo off
setlocal EnableExtensions
title Dynamic LMS Konstanta - Launcher
cd /d "%~dp0"

echo ========================================================
echo   Dynamic LMS Konstanta - Server, Vite, dan Cloudflare
echo ========================================================
echo.

REM Cek ketersediaan PHP
where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan di PATH. Pastikan Laragon/PHP aktif.
    pause
    exit /b 1
)

REM Cek ketersediaan NPM
where npm >nul 2>&1
if errorlevel 1 (
    echo [ERROR] npm/Node.js tidak ditemukan di PATH.
    pause
    exit /b 1
)

REM Cari cloudflared (PATH dulu, lalu lokasi instalasi default Windows)
set "CLOUDFLARED_BIN="
where cloudflared >nul 2>&1
if not errorlevel 1 set "CLOUDFLARED_BIN=cloudflared"
if "%CLOUDFLARED_BIN%"=="" if exist "C:\Program Files (x86)\cloudflared\cloudflared.exe" set "CLOUDFLARED_BIN=C:\Program Files (x86)\cloudflared\cloudflared.exe"
if "%CLOUDFLARED_BIN%"=="" if exist "C:\Program Files\cloudflared\cloudflared.exe" set "CLOUDFLARED_BIN=C:\Program Files\cloudflared\cloudflared.exe"

if "%CLOUDFLARED_BIN%"=="" (
    echo [ERROR] cloudflared tidak ditemukan. Pasang cloudflared atau tambahkan ke PATH.
    pause
    exit /b 1
)

REM Peringatan ringan bila MySQL (port 3306) belum menyala
netstat -ano | findstr ":3306 " | findstr "LISTENING" >nul 2>&1
if errorlevel 1 (
    echo [PERINGATAN] Port MySQL 3306 belum aktif. Pastikan Laragon sudah Start All.
    echo.
)

REM Hapus public\hot agar Laravel selalu memuat aset build lewat HTTPS tunnel
if exist "public\hot" (
    echo [1/4] Menghapus public\hot agar Vite tidak mengarah ke localhost:5173...
    del /f /q "public\hot" >nul
) else (
    echo [1/4] Mode produksi Vite siap: public\hot tidak ada.
)

REM Build awal Vite sebelum server dibuka
echo [2/4] Membangun aset Vite (npm run build)...
call npm run build
if errorlevel 1 (
    echo [ERROR] Build Vite gagal. Periksa error di atas.
    pause
    exit /b 1
)

REM Jalankan Laravel artisan serve di jendela terpisah
echo [3/4] Menjalankan php artisan serve di http://127.0.0.1:8000 ...
start "DynamicLMS - Laravel Server" cmd /k php artisan serve --host=127.0.0.1 --port=8000

REM Jalankan Vite build watch (tanpa public\hot, aman untuk tunnel 1-port)
echo [3/4] Menjalankan Vite build watch (auto-rebuild CSS/JS)...
start "DynamicLMS - Vite Watch" cmd /k npx.cmd vite build --watch

REM Beri jeda singkat agar port 8000 siap menerima koneksi tunnel
timeout /t 2 /nobreak >nul

echo.
echo [4/4] Membuka Cloudflare Tunnel ke http://127.0.0.1:8000 ...
echo       URL publik (https://*.trycloudflare.com) akan muncul di bawah ini.
echo       Tekan Ctrl+C untuk menutup tunnel, lalu tutup 2 jendela server/Vite.
echo.
"%CLOUDFLARED_BIN%" tunnel --url http://127.0.0.1:8000

echo.
echo Tunnel berhenti. Tutup jendela "DynamicLMS - Laravel Server" dan "DynamicLMS - Vite Watch" jika sudah selesai.
pause

@echo off
setlocal EnableExtensions
title Dynamic LMS Konstanta - Setup rembg Python
cd /d "%~dp0"

echo ========================================================
echo   Dynamic LMS Konstanta - Setup Hapus Background rembg
echo ========================================================
echo.

REM Cari Python 3 di PATH
set "PY_CMD="
where py >nul 2>&1
if not errorlevel 1 set "PY_CMD=py -3"
if "%PY_CMD%"=="" (
    where python >nul 2>&1
    if not errorlevel 1 set "PY_CMD=python"
)

if "%PY_CMD%"=="" (
    echo [ERROR] Python 3 tidak ditemukan di PATH.
    echo         Pasang Python 3.10 atau 3.11 dari python.org dengan opsi "Add Python to PATH".
    pause
    exit /b 1
)

echo [1/4] Membuat virtual environment lokal di .venv ...
if not exist ".venv\Scripts\python.exe" (
    %PY_CMD% -m venv .venv
    if errorlevel 1 goto :fail_venv
) else (
    echo       Folder .venv sudah ada, lanjut instalasi paket.
)

echo.
echo [2/4] Memperbarui pip dan memasang rembg[cpu] + pillow ...
".venv\Scripts\python.exe" -m pip install --upgrade pip
if errorlevel 1 goto :fail_pip

".venv\Scripts\python.exe" -m pip install "rembg[cpu]" pillow
if errorlevel 1 goto :fail_pip

echo.
echo [3/4] Memeriksa instalasi rembg melalui scripts\remove_bg.py --check ...
".venv\Scripts\python.exe" "scripts\remove_bg.py" --check
if errorlevel 1 goto :fail_check

echo.
echo [4/4] Mengunduh model potret manusia u2net_human_seg (~176 MB, sekali saja)...
".venv\Scripts\python.exe" "scripts\remove_bg.py" --warmup u2net_human_seg
if errorlevel 1 goto :fail_warmup

echo.
echo ========================================================
echo   BERHASIL! rembg siap dipakai otomatis oleh DynamicLMS.
echo   Laravel otomatis memakai .venv\Scripts\python.exe.
echo ========================================================
pause
exit /b 0

:fail_venv
echo [ERROR] Gagal membuat virtual environment .venv. Pastikan Python 3.10-3.12 terpasang.
pause
exit /b 1

:fail_pip
echo [ERROR] Gagal memasang paket rembg[cpu] / pillow. Periksa koneksi internet dan versi Python (disarankan Python 3.10-3.12).
pause
exit /b 1

:fail_check
echo [ERROR] Pemeriksaan rembg gagal. Periksa pesan error di atas.
pause
exit /b 1

:fail_warmup
echo [PERINGATAN] Paket rembg terpasang, tetapi unduh awal model u2net_human_seg gagal. Model akan diunduh otomatis saat upload pertama.
pause
exit /b 1

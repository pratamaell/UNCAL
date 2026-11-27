@echo off
setlocal
cd /d "%~dp0"

set "PHP_EXE="
for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%~fD\php.exe" set "PHP_EXE=%%~fD\php.exe"

if not defined PHP_EXE (
    echo PHP Laragon tidak ditemukan di C:\laragon\bin\php\.
    echo Pastikan Laragon dan PHP sudah terpasang di lokasi tersebut.
    pause
    exit /b 1
)

echo PHP Laragon yang dipakai:
"%PHP_EXE%" -v
echo.
echo UNCAL memakai PostgreSQL pada port 5432. MySQL Laragon di port 3306 tidak menggantikan database tersebut.
echo Jalankan PostgreSQL 18 dari Services Windows sebelum membuka halaman.
echo.
"%PHP_EXE%" -r "if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) { fwrite(STDERR, 'Driver pdo_pgsql tidak tersedia pada PHP Laragon ini.' . PHP_EOL); exit(1); }"
if errorlevel 1 (
    echo Aktifkan ekstensi PostgreSQL pada PHP Laragon atau pilih versi PHP yang menyediakannya.
    pause
    exit /b 1
)

netstat -ano | findstr /C:"127.0.0.1:8000" | findstr /C:"LISTENING" >nul
if not errorlevel 1 (
    echo Server sudah mendengarkan pada port 8000.
    echo Hentikan jendela server lama dengan Ctrl+C sebelum menjalankan ulang.
    start "" "http://127.0.0.1:8000"
    pause
    exit /b
)

echo Server UNCAL akan tersedia di http://127.0.0.1:8000
echo Biarkan jendela ini tetap terbuka. Tekan Ctrl+C untuk menghentikan server.
timeout /t 2 >nul
start "" "http://127.0.0.1:8000"
"%PHP_EXE%" -S 127.0.0.1:8000 -t public public\index.php
pause

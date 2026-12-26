@echo off
setlocal EnableExtensions
title Kompetensi SDM
cd /d "%~dp0"
set "PORT=8090"
set "ALAMAT=127.0.0.1"
if /i "%~1"=="jaringan" set "ALAMAT=0.0.0.0"

set "PHP="
for %%P in ("%~d0\xampp\php\php.exe" "D:\xampp\php\php.exe" "C:\xampp\php\php.exe" "D:\xampp\php88\php.exe" "C:\php\php.exe") do if not defined PHP if exist "%%~P" set "PHP=%%~P"
if not defined PHP for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
if not defined PHP goto tanpaphp
for %%P in ("%PHP%") do set "PHPDIR=%%~dpP"
set "PATH=%PHPDIR%;%PATH%"

"%PHP%" -n -r "exit(PHP_VERSION_ID < 70300 ? 1 : 0);"
if errorlevel 1 goto phplama
"%PHP%" -n -d "extension_dir=%PHPDIR%ext" -d extension=mbstring -d extension=pdo_sqlite -r "exit(extension_loaded('mbstring') and extension_loaded('pdo_sqlite') ? 0 : 1);"
if errorlevel 1 goto tanpaekstensi

echo.
echo   Kompetensi SDM berjalan di http://127.0.0.1:%PORT%
echo   Biarkan jendela ini terbuka selama aplikasi dipakai.
if "%ALAMAT%"=="0.0.0.0" (
  echo.
  echo   Dari perangkat lain di jaringan yang sama, buka http://ALAMAT-IP:%PORT%
  echo   Alamat IP komputer ini:
  ipconfig | findstr /i "IPv4"
)
echo.
rem Browser dibuka sedetik kemudian, setelah server siap
start "" /min cmd /c "ping -n 2 127.0.0.1 >nul & start http://127.0.0.1:%PORT%"
"%PHP%" -n -d "extension_dir=%PHPDIR%ext" -d extension=mbstring -d extension=pdo_sqlite -d extension=pdo_mysql -d display_startup_errors=0 -d memory_limit=256M -d upload_max_filesize=6M -d post_max_size=12M -S %ALAMAT%:%PORT% -t "%~dp0." "%~dp0router.php"
echo.
echo   Aplikasi berhenti. Kalau ada tulisan "Failed to listen", aplikasinya sudah berjalan di jendela lain.
pause
exit /b

:tanpaphp
echo PHP tidak ditemukan. Pasang XAMPP dari https://www.apachefriends.org lalu jalankan lagi.
pause
exit /b 1
:phplama
echo Versi PHP di %PHP% terlalu lama atau tidak bisa dijalankan. Butuh PHP 7.3 atau lebih baru.
pause
exit /b 1
:tanpaekstensi
echo PHP di %PHP% tidak punya ekstensi mbstring atau pdo_sqlite.
echo Pasang ulang XAMPP, atau kirim foto jendela ini.
pause
exit /b 1

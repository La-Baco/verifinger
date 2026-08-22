@echo off
setlocal enabledelayedexpansion

title VeriFinger - Startup Launcher

echo ================================================================
echo   VERIFINGER LOCAL WEB APPLICATION
echo ================================================================
echo.

:: 1. Tentukan Direktori Aplikasi
set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

:: 2. Deteksi Embedded PHP Binary
if exist "%APP_DIR%\bin\php\php.exe" (
    set "PHP_EXE=%APP_DIR%\bin\php\php.exe"
    set "PHPRC_DIR=%APP_DIR%\bin\php"
) else if exist "%APP_DIR%\php\php.exe" (
    set "PHP_EXE=%APP_DIR%\php\php.exe"
    set "PHPRC_DIR=%APP_DIR%\php"
) else (
    set "PHP_EXE=php.exe"
    set "PHPRC_DIR="
)

:: 3. Deteksi Artisan Script
if exist "%APP_DIR%\artisan" (
    set "ARTISAN=%APP_DIR%\artisan"
    set "LARAVEL_DIR=%APP_DIR%"
) else if exist "%APP_DIR%\app\artisan" (
    set "ARTISAN=%APP_DIR%\app\artisan"
    set "LARAVEL_DIR=%APP_DIR%\app"
) else (
    echo [ERROR] Script artisan tidak ditemukan di %APP_DIR%
    pause
    exit /b 1
)

:: 4. Deteksi Biometric Service Binary
if exist "%APP_DIR%\biometric-service\BiometricService.exe" (
    set "BIO_EXE=%APP_DIR%\biometric-service\BiometricService.exe"
    set "BIO_DIR=%APP_DIR%\biometric-service"
) else if exist "%APP_DIR%\app\biometric-service\BiometricService.exe" (
    set "BIO_EXE=%APP_DIR%\app\biometric-service\BiometricService.exe"
    set "BIO_DIR=%APP_DIR%\app\biometric-service"
) else (
    set "BIO_EXE="
    set "BIO_DIR="
)

echo [1/4] Memeriksa status Laravel Web Server (Port 8000)...

:: 5. Pengecekan Process/Port 8000 untuk mencegah duplikasi proses
powershell -NoProfile -Command "try { $r = (Invoke-WebRequest -Uri 'http://127.0.0.1:8000/login' -UseBasicParsing -TimeoutSec 1).StatusCode; if ($r -eq 200) { exit 0 } else { exit 1 } } catch { exit 1 }"
if %ERRORLEVEL% equ 0 (
    echo       -> Laravel Server sudah aktif di http://127.0.0.1:8000 (menghindari duplikasi proses).
) else (
    echo       -> Memulai Laravel Web Server di http://127.0.0.1:8000...
    if defined PHPRC_DIR (
        set "PHPRC=%PHPRC_DIR%"
    )
    powershell -NoProfile -WindowStyle Hidden -Command "Start-Process -FilePath '%PHP_EXE%' -ArgumentList '%ARTISAN% serve --host=127.0.0.1 --port=8000' -WorkingDirectory '%LARAVEL_DIR%' -WindowStyle Hidden"
    
    echo [2/4] Menunggu kesiapan server Laravel...
    set /a RETRY_COUNT=0
    :WAIT_LARAVEL
    timeout /t 1 /nobreak >nul
    set /a RETRY_COUNT+=1
    powershell -NoProfile -Command "try { $r = (Invoke-WebRequest -Uri 'http://127.0.0.1:8000/login' -UseBasicParsing -TimeoutSec 1).StatusCode; if ($r -eq 200) { exit 0 } else { exit 1 } } catch { exit 1 }"
    if %ERRORLEVEL% equ 0 (
        echo       -> Server Laravel siap merespons HTTP 200 dalam !RETRY_COUNT! detik.
    ) else (
        if !RETRY_COUNT! geq 20 (
            echo       -> [PERINGATAN] Timeout menunggu kesiapan server, melanjutkan proses...
        ) else (
            goto WAIT_LARAVEL
        )
    )
)

:: 6. Pengecekan Process/Port 8088 untuk BiometricService
echo [3/4] Memeriksa status Biometric Service ZK4500 (Port 8088)...
if defined BIO_EXE (
    powershell -NoProfile -Command "try { $r = (Invoke-WebRequest -Uri 'http://127.0.0.1:8088/device/status' -UseBasicParsing -TimeoutSec 1).StatusCode; if ($r -eq 200) { exit 0 } else { exit 1 } } catch { exit 1 }"
    if %ERRORLEVEL% equ 0 (
        echo       -> BiometricService sudah aktif di http://127.0.0.1:8088 (menghindari duplikasi proses).
    ) else (
        echo       -> Memulai BiometricService.exe di latar belakang...
        powershell -NoProfile -WindowStyle Hidden -Command "Start-Process -FilePath '%BIO_EXE%' -WorkingDirectory '%BIO_DIR%' -WindowStyle Hidden"
        
        set /a BIO_RETRY=0
        :WAIT_BIO
        timeout /t 1 /nobreak >nul
        set /a BIO_RETRY+=1
        powershell -NoProfile -Command "try { $r = (Invoke-WebRequest -Uri 'http://127.0.0.1:8088/device/status' -UseBasicParsing -TimeoutSec 1).StatusCode; if ($r -eq 200) { exit 0 } else { exit 1 } } catch { exit 1 }"
        if %ERRORLEVEL% equ 0 (
            echo       -> BiometricService siap merespons dalam !BIO_RETRY! detik.
        ) else (
            if !BIO_RETRY! geq 8 (
                echo       -> [INFO] BiometricService sedang inisialisasi di latar belakang.
            ) else (
                goto WAIT_BIO
            )
        )
    )
) else (
    echo       -> [INFO] BiometricService binary tidak terpasang secara lokal.
)

:: 7. Membuka Browser Default (Prioritas: Chrome -> Edge -> Default Browser)
echo [4/4] Membuka browser ke http://127.0.0.1:8000/login...

set "TARGET_URL=http://127.0.0.1:8000/login"
set "BROWSER_FOUND=0"

:: Cek Google Chrome
if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles%\Google\Chrome\Application\chrome.exe" "%TARGET_URL%"
    set "BROWSER_FOUND=1"
) else if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    start "" "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" "%TARGET_URL%"
    set "BROWSER_FOUND=1"
) else if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" (
    start "" "%LocalAppData%\Google\Chrome\Application\chrome.exe" "%TARGET_URL%"
    set "BROWSER_FOUND=1"
)

:: Cek Microsoft Edge jika Chrome belum ditemukan
if !BROWSER_FOUND! equ 0 (
    if exist "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" (
        start "" "%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe" "%TARGET_URL%"
        set "BROWSER_FOUND=1"
    ) else if exist "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" (
        start "" "%ProgramFiles%\Microsoft\Edge\Application\msedge.exe" "%TARGET_URL%"
        set "BROWSER_FOUND=1"
    )
)

:: Fallback ke Default Browser Windows
if !BROWSER_FOUND! equ 0 (
    start "" "%TARGET_URL%"
)

echo.
echo ================================================================
echo   VERIFINGER BERHASIL DIJALANKAN!
echo   Aplikasi dapat diakses pada: http://127.0.0.1:8000/login
echo ================================================================
echo.

endlocal

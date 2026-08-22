@echo off
setlocal enabledelayedexpansion

title VeriFinger - Stop Services

echo ================================================================
echo   VERIFINGER SERVICE TERMINATOR
echo ================================================================
echo.

echo [1/2] Menghentikan BiometricService.exe jika sedang berjalan...
taskkill /F /IM BiometricService.exe 2>nul
if %ERRORLEVEL% equ 0 (
    echo       -> BiometricService.exe berhasil dihentikan.
) else (
    echo       -> BiometricService.exe tidak sedang berjalan.
)

echo [2/2] Memeriksa dan menghentikan PHP Laravel server di port 8000...
powershell -NoProfile -Command "$conns = Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue; if ($conns) { foreach ($c in $conns) { $pidToKill = $c.OwningProcess; if ($pidToKill -gt 0) { Stop-Process -Id $pidToKill -Force -ErrorAction SilentlyContinue; Write-Host \"       -> Laravel server (PID: $pidToKill) berhasil dihentikan.\" } } } else { Write-Host \"       -> Laravel server tidak sedang berjalan di port 8000.\" }"

echo.
echo ================================================================
echo   SELURUH SERVICE VERIFINGER BERHASIL DIHENTIKAN.
echo ================================================================
echo.

timeout /t 2 /nobreak >nul 2>&1
endlocal

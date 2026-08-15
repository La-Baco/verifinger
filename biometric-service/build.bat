@echo off
set CSC_PATH=C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe

if not exist "%CSC_PATH%" (
    set CSC_PATH=C:\Windows\Microsoft.NET\Framework\v4.0.30319\csc.exe
)

echo Compiling BiometricService with %CSC_PATH%...

"%CSC_PATH%" /target:exe /platform:x64 /out:BiometricService.exe /r:libzkfpcsharp.dll,System.Web.Extensions.dll,System.Net.dll,System.Core.dll src\*.cs

if %ERRORLEVEL% equ 0 (
    echo Build SUCCESS: BiometricService.exe created.
) else (
    echo Build FAILED with error code %ERRORLEVEL%.
)

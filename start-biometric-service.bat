@echo off
title ZKTeco ZK4500 Biometric Service
echo Starting ZKTeco ZK4500 Biometric Service...
cd /d "%~dp0biometric-service"
BiometricService.exe
pause

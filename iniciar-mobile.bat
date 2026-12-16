@echo off
title BeautyPro - Porta Mobile (Wi-Fi / Rede Local)
echo ========================================================
echo   BeautyPro - Servidor Mobile na Porta 8080
echo ========================================================
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /i "IPv4"') do (
  for /f "tokens=1" %%b in ("%%a") do (
    echo   Acesse no celular (mesmo Wi-Fi^): http://%%b:8080
  )
)
echo   Acesso local no PC:                http://localhost:8080
echo ========================================================
"C:\xampp\php\php.exe" -S 0.0.0.0:8080 -t "%~dp0public" "%~dp0public\index.php"
pause

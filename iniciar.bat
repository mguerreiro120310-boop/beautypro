@echo off
title BeautyPro - Servidor Local
echo Iniciando BeautyPro em http://localhost:8000 ...
start "" "http://localhost:8000"
"C:\xampp\php\php.exe" -S localhost:8000 -t "%~dp0public" "%~dp0public\index.php"
pause

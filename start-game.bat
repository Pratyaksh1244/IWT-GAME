@echo off
cd /d "%~dp0"
echo Starting Neon Cipher Grid PHP Server on http://localhost:8000 ...
start "" "http://localhost:8000/index.php"
php -S localhost:8000
pause

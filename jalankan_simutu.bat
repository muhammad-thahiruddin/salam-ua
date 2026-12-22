@echo off
title SIMUTU-UA Server Lokal
set "PATH=e:\projects\ami_ua_2026\.tools\php;e:\projects\ami_ua_2026\.tools\composer;%PATH%"
cd /d "e:\projects\ami_ua_2026\simutu-ua"
echo ======================================================
echo   SIMUTU-UA - Server Lokal (http://127.0.0.1:8010/admin)
echo   Tekan Ctrl+C untuk menghentikan server.
echo ======================================================
php artisan serve --host=127.0.0.1 --port=8010
pause

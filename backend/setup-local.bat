@echo off
REM Local setup for Windows + XAMPP. Run from the backend folder: setup-local.bat
chcp 65001 >nul
echo === Cineprogram local setup ===

where php >nul 2>nul || (echo PHP not found in PATH. Add E:\xampp\php to PATH. & exit /b 1)
where composer >nul 2>nul || (echo Composer not found. Install from https://getcomposer.org & exit /b 1)
where npm >nul 2>nul || (echo Node.js not found. Install Node 22 from https://nodejs.org & exit /b 1)

call composer install --no-interaction || exit /b 1
if not exist .env copy .env.example .env
php artisan key:generate
call npm install || exit /b 1
call npm run build || exit /b 1

echo.
echo Make sure MySQL is running in XAMPP and the empty database "cineprogram" exists.
pause
php artisan migrate:fresh --seed --force || exit /b 1
php artisan storage:link

echo.
echo Done. Start with:  php artisan serve   then open http://localhost:8000

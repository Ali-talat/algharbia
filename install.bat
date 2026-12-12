@echo off
chcp 65001 >nul
call composer install || goto :err
if not exist .env copy .env.example .env
call php artisan key:generate
call php artisan migrate --seed || goto :err
echo تم التثبيت. شغّل: php artisan serve
goto :eof
:err
echo حدث خطأ في التثبيت

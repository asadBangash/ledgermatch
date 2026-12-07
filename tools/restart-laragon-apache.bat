@echo off
:: Restarts Laragon Apache so new .test vhosts (e.g. ledgermatch.test) load.
set HTTPD=D:\laragon\bin\apache\httpd-2.4.62-240904-win64-VS17\bin\httpd.exe
set CONF=D:\laragon\bin\apache\httpd-2.4.62-240904-win64-VS17\conf\httpd.conf
taskkill /F /IM httpd.exe >nul 2>&1
timeout /t 2 /nobreak >nul
start "" /B "%HTTPD%" -f "%CONF%"
echo Apache restarted. Open http://ledgermatch.test/login
pause
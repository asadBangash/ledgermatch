@echo off
:: Run this file as Administrator (right-click -> Run as administrator)
set HOSTS=%SystemRoot%\System32\drivers\etc\hosts
findstr /C:"ledgermatch.test" %HOSTS% >nul 2>&1
if %errorlevel%==0 (
  echo ledgermatch.test is already in your hosts file.
) else (
  echo 127.0.0.1      ledgermatch.test       #laragon magic!>>%HOSTS%
  echo Added ledgermatch.test to hosts file.
)
echo.
echo Next: In Laragon, click Menu - Apache - Reload
pause
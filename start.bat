@echo off
REM ============================================================
REM  SIMAD Thesis Repository - start everything with one click
REM    - Laravel web app   ->  http://127.0.0.1:8000
REM    - Python AI service ->  http://127.0.0.1:8001
REM  Each runs in its own window. Close a window (or press
REM  Ctrl+C in it) to stop that service.
REM ============================================================

REM Use Herd's real php.exe, NOT the "php" alias: artisan serve
REM re-spawns a child PHP process and the .bat wrapper breaks that
REM on Windows ("Failed to listen on 127.0.0.1:8000").
set "PHP_EXE=C:\Users\HP\.config\herd\bin\php84\php.exe"

REM Project root without a trailing backslash (avoids \" quoting bugs).
set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"

cd /d "%ROOT%"

echo Starting GROBID (PDF references/chapters) in Docker on port 8070 ...
docker start grobid >nul 2>&1

echo Starting Laravel web app on http://127.0.0.1:8000 ...
start "SIMAD - Laravel" /d "%ROOT%" cmd /k ""%PHP_EXE%" artisan serve --host=127.0.0.1 --port=8000 --no-reload"

echo Starting Python AI service on http://127.0.0.1:8001 ...
start "SIMAD - AI Service" /d "%ROOT%\python-service" cmd /k ".venv\Scripts\python.exe main.py"

echo Starting queue worker (runs AI extraction in the background) ...
start "SIMAD - Queue Worker" /d "%ROOT%" cmd /k ""%PHP_EXE%" -d memory_limit=512M artisan queue:work --tries=2 --timeout=600"

echo.
echo ============================================================
echo   Both services are launching in separate windows.
echo.
echo   App        : http://127.0.0.1:8000
echo   Admin login: http://127.0.0.1:8000/admin/login
echo   AI health  : http://127.0.0.1:8001/health
echo.
echo   The AI service takes ~30-60s the first time while it
echo   loads its models - wait for "Application startup complete".
echo ============================================================
echo.
echo This window can be closed. Press any key to close it.
pause >nul

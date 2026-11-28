@echo off
echo ==========================================
echo    AyuKoin Microservices Launcher
echo ==========================================
echo.

echo [1/4] Starting Auth Service on port 8001...
start "Auth Service :8001" cmd /k "cd /d %~dp0auth-service && venv\Scripts\activate && uvicorn main:app --host 0.0.0.0 --port 8001 --reload"
timeout /t 3 /nobreak > nul

echo [2/4] Starting Coin Service on port 8002...
start "Coin Service :8002" cmd /k "cd /d %~dp0coin-service && venv\Scripts\activate && uvicorn main:app --host 0.0.0.0 --port 8002 --reload"
timeout /t 2 /nobreak > nul

echo [3/4] Starting User Service on port 8003...
start "User Service :8003" cmd /k "cd /d %~dp0user-service && venv\Scripts\activate && uvicorn main:app --host 0.0.0.0 --port 8003 --reload"
timeout /t 2 /nobreak > nul

echo [4/4] Starting Reward Service on port 8004...
start "Reward Service :8004" cmd /k "cd /d %~dp0reward-service && venv\Scripts\activate && uvicorn main:app --host 0.0.0.0 --port 8004 --reload"

echo.
echo ==========================================
echo   All services started!
echo   Auth:   http://localhost:8001/docs
echo   Coin:   http://localhost:8002/docs
echo   User:   http://localhost:8003/docs
echo   Reward: http://localhost:8004/docs
echo ==========================================
echo.
echo Press any key to close this window...
pause > nul

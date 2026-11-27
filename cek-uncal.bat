@echo off
title Pemeriksaan UNCAL
echo === Port server web 8000 ===
netstat -ano | findstr ":8000"
echo.
echo === Proses PHP ===
tasklist /FI "IMAGENAME eq php.exe"
echo.
echo === PostgreSQL 18 (port 5432) ===
if exist "C:\Program Files\PostgreSQL\18\bin\pg_isready.exe" (
  "C:\Program Files\PostgreSQL\18\bin\pg_isready.exe" -h 127.0.0.1 -p 5432
) else (
  echo pg_isready tidak ditemukan di instalasi PostgreSQL 18.
)
echo.
echo === Respons aplikasi pada port 8000 ===
curl.exe --max-time 5 -sS -o NUL -w "HTTP %%{http_code}\n" http://127.0.0.1:8000/
pause

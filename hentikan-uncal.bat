@echo off
title Hentikan server UNCAL
powershell.exe -NoProfile -Command "$owners = @(Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue | Select-Object -ExpandProperty OwningProcess -Unique); if ($owners.Count -eq 0) { Write-Output 'Tidak ada server di port 8000.' }; foreach ($owner in $owners) { $proc = Get-Process -Id $owner -ErrorAction SilentlyContinue; if ($proc -and $proc.ProcessName -eq 'php') { Stop-Process -Id $owner -Force; Write-Output ('Server PHP dihentikan, PID ' + $owner) } }"
pause

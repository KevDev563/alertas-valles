# Inicia la API y el simulador de datos de demo (cada 15 minutos)
# Uso: clic derecho > Ejecutar con PowerShell, o desde PowerShell: .\iniciar-demo.ps1

$backend = Join-Path $PSScriptRoot "backend"

Write-Host "Iniciando API Laravel en http://0.0.0.0:8000 ..." -ForegroundColor Cyan
Start-Process powershell -ArgumentList '-NoExit', '-Command', "cd '$backend'; php artisan serve --host=0.0.0.0 --port=8000"

Start-Sleep -Seconds 2

Write-Host "Iniciando simulador de datos cada 15 minutos..." -ForegroundColor Cyan
Start-Process powershell -ArgumentList '-NoExit', '-Command', "cd '$backend'; php artisan demo:simulate --loop --minutes=15"

Write-Host ""
Write-Host "Listo. Se abrieron dos ventanas:" -ForegroundColor Green
Write-Host "  1) API (php artisan serve)"
Write-Host "  2) Simulador de datos (lecturas, alertas y avisos cada 15 min)"
Write-Host ""
Write-Host "Para detener: cierra ambas ventanas o presiona Ctrl+C en cada una."
Write-Host "Prueba rápida: en la ventana del simulador verás un ciclo inmediato y luego esperará 15 min."

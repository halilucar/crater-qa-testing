# Playwright HTML Raporu ve Trace Viewer'i tarayicida acar
Set-Location $PSScriptRoot
Write-Host "Playwright HTML Test Raporu aciliyor..." -ForegroundColor Cyan
npx playwright show-report playwright-report

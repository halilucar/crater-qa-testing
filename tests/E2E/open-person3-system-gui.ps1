# KISI 3 - Sistem Testlerini Playwright Etkilesimli GUI Modunda Calistir (TC-PAY-033 .. TC-PAY-038)
# Hocaniza sistem testlerini gorsel olarak sunmak icin bu scripti calistirin.
Set-Location $PSScriptRoot
Write-Host "Playwright Interactive UI Mode GUI aciliyor (Kisi 3 Sistem & Yasam Dongusu Testleri)..." -ForegroundColor Cyan
Write-Host "Crater yerel sunucusu (PHP 8.1) otomatik baslatilacaktir." -ForegroundColor Gray
npx playwright test tests/person3.system.spec.ts --ui

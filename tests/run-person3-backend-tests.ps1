# KISI 3 - Tum Backend Testlerini (Unit + API + Security = 26 Test) PHP 8.1 + Pest ile Calistir
$repoRoot = Split-Path $PSScriptRoot -Parent
$portablePhpDir = Join-Path (Split-Path $repoRoot -Parent) "crater-tools\php81"

if ($env:CRATER_PHP_BIN -and (Test-Path $env:CRATER_PHP_BIN)) {
    $phpBin = $env:CRATER_PHP_BIN
} elseif (Test-Path (Join-Path $portablePhpDir "php.exe")) {
    $env:PATH = "$portablePhpDir;$env:PATH"
    $phpBin = Join-Path $portablePhpDir "php.exe"
} else {
    $phpBin = "php"
}

Set-Location $repoRoot
Write-Host "Kullanilan PHP: $phpBin" -ForegroundColor Gray

Write-Host "`n=== 1/3: BIRIM TESTLERI (TC-PAY-001 .. TC-PAY-012) ===" -ForegroundColor Cyan
& $phpBin vendor/bin/pest tests/Unit/Person3/PaymentExpenseSecurityUnitTest.php

Write-Host "`n=== 2/3: API & ENTEGRASYON TESTLERI (TC-PAY-013 .. TC-PAY-022) ===" -ForegroundColor Cyan
& $phpBin vendor/bin/pest tests/Feature/Person3/PaymentExpenseSettingsApiTest.php

Write-Host "`n=== 3/3: GUVENLIK & SINIR DEGER TESTLERI (TC-PAY-039 .. TC-PAY-042) ===" -ForegroundColor Cyan
& $phpBin vendor/bin/pest tests/Feature/Person3/SecurityBoundaryTest.php

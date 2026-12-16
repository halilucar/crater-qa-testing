# Playwright GUI Sistem Testleri Sunum ve Çalıştırma Rehberi (KİŞİ 3)

Bu rehber, Crater projesindeki **KİŞİ 3** testlerini — özellikle hocanızın görsel olarak incelemek istediği **Sistem & Yaşam Döngüsü Testlerini (`TC-PAY-033` – `TC-PAY-038`)** — **Playwright Interactive UI Mode GUI** üzerinde tek komutla canlı çalıştırmanız için hazırlanmıştır.

---

## 1. Sistem Testlerini GUI Penceresinde Canlı Çalıştırma (Önerilen Sunum Yöntemi)

Repo kök dizininde PowerShell açın ve aşağıdaki komutu çalıştırın:

```powershell
.\tests\E2E\open-person3-system-gui.ps1
```

*(Veya doğrudan `tests\E2E` klasöründe: `npm run gui:person3:system`)*

### Sunum Sırasında Neler Göreceksiniz?
1. Playwright otomatik olarak yerel Crater sunucusunu (`http://127.0.0.1:8000`, PHP 8.1 + SQLite) başlatır ve **Playwright UI Mode** masaüstü GUI penceresini açar.
2. Sol menüde `person3.system.spec.ts` altında 6 sistem testi listelenir:
   - `TC-PAY-033`: İki Aşamalı Kısmi Tahsilat Kapatma Döngüsü (`300 + 700 = 1000`) — **PASS**
   - `TC-PAY-034`: Birden Fazla Faturanın Ayrı Ödemelerle Dengelenmesi — **PASS**
   - `TC-PAY-035`: Ödeme Silindiğinde Faturanın Tekrar Borçlanması (Rollback) — **FAIL (`base_due_amount` Dashboard Hatası)**
   - `TC-PAY-036`: Eklenen Giderin Dashboard Kar/Zarar Hesabına Yansıması — **PASS**
   - `TC-PAY-037`: Çapraz Kurlu Ödemede (`100 EUR @ 1.10 USD`) Kur Farkı Mutabakatı — **PASS**
   - `TC-PAY-038`: Ödeme Kaydedildiğinde Otomatik Makbuz Postalama (`SendPaymentMail`) — **FAIL**
3. Her testin yanındaki **▶ (Run)** butonuna bastığınızda her adım (`test.step`) canlı çalışır; üstteki zaman çizelgesinde (Timeline) tıklama anlarının gerçek DOM anlık görüntüleri, sağda Network/Console/Errors sekmeleri görüntülenir.

> **Not:** Testleri görünür Chromium penceresinde izlemek için `tests\E2E` altında `npm run gui:headed` çalıştırabilirsiniz.

---

## 2. Tüm UI + Sistem Testlerini GUI Modunda Açma

```powershell
.\tests\E2E\open-all-gui.ps1
```

---

## 3. Playwright HTML Raporu, Videolar ve Trace Viewer

```powershell
.\tests\E2E\open-html-report.ps1
```

---

## 4. Backend Testlerini (Unit + API + Security = 26 Test) Çalıştırma

```powershell
.\tests\run-person3-backend-tests.ps1
```

---

## 5. Kaynak Kodun Değiştirilmediğini Doğrulama

```powershell
git diff HEAD~1 -- app/ resources/ routes/ database/ config/
```
Çıktı tamamen boş dönecektir.

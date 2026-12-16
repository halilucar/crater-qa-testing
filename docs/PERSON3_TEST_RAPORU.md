# Crater Açık Kaynak Fatura & Muhasebe Sistemi
## Yüksek Lisans Yazılım Kalitesi ve Test Teknikleri — KİŞİ 3 Kapsamlı Test Raporu ve Hata Kataloğu

**Tarih:** 15 Aralık 2026  
**Test Edilen Proje:** `crater-invoice/crater` (v6.0.6, commit `05d5ce26`)  
**Sorumlu Modül:** KİŞİ 3 — Ödemeler, Giderler, Finansal Ayarlar ve Güvenlik (RBAC)  
**Test Kapsamı:** 42 Test Senaryosu (`TC-PAY-001` – `TC-PAY-042`)  
**Kaynak Kod Değişikliği:** **0 satır** (`git diff` tamamen boştur — yalnızca test ve dokümantasyon eklenmiştir)

---

## 1. Yönetici Özeti

| Test Seviyesi / Türü | Test ID Aralığı | Toplam | PASS | FAIL | Başarı Oranı | Araç |
|---|---|---:|---:|---:|---:|---|
| **Birim Testleri (UNIT)** | `TC-PAY-001` – `TC-PAY-012` | 12 | 7 | 5 | %58.3 | Pest PHP / PHPUnit (PHP 8.1.34) |
| **API & Entegrasyon (API)** | `TC-PAY-013` – `TC-PAY-022` | 10 | 8 | 2 | %80.0 | Pest PHP + Laravel HTTP / SQLite |
| **UI & E2E Testleri (UI)** | `TC-PAY-023` – `TC-PAY-032` | 10 | 5 | 5 | %50.0 | Playwright (Chromium GUI + Trace/Video) |
| **Sistem & İş Mantığı (SYS)** | `TC-PAY-033` – `TC-PAY-038` | 6 | 4 | 2 | %66.7 | Playwright Interactive UI Mode (`--ui`) + DB Verify |
| **Güvenlik & Sınır Değer (SEC)** | `TC-PAY-039` – `TC-PAY-042` | 4 | 3 | 1 | %75.0 | Pest PHP + Sanctum + Bouncer RBAC |
| **GENEL TOPLAM** | **`TC-PAY-001` – `TC-PAY-042`** | **42** | **27** | **15** | **%64.3** | **Pest PHP + Playwright GUI** |

---

## 2. Test Ortamı ve Kurulum Mimarisi

- **Backend Çalıştırma Ortamı:** Portable PHP 8.1.34 (`crater-tools/php81`, tüm gerekli uzantılar aktif: `pdo_sqlite`, `sqlite3`, `gd`, `zip`, `mbstring`, `fileinfo`, `openssl`, `bcmath`, `exif`, `curl`). Laravel 8.83.16 ve kilitli bağımlılıklarla (`nesbot/carbon`, `facade/ignition`) tam uyumluluk sağlamak amacıyla Crater `Dockerfile` hedef sürümü olan PHP 8.1 kullanılmıştır.
- **Veritabanı:** Birim/API/Güvenlik testlerinde SQLite `:memory:` (`RefreshDatabase`); canlı E2E/Sistem testlerinde her senaryodan önce `tests/E2E/helpers/seed-person3.php` ile temizlenen ve deterministik verilerle doldurulan yerel SQLite veritabanı (`crater_e2e.sqlite`).
- **Görsel (GUI) Sistem Test Aracı:** `@playwright/test` (`Chromium 160`). Tüm UI ve Sistem testleri için `trace: 'on'`, `video: 'on'` ve `screenshot: 'on'` aktif edilmiş; ayrıca `npx playwright test tests/person3.system.spec.ts --ui` ile etkileşimli görsel test koşucusu (GUI) hazırlanmıştır.

### Test Dosyaları Dizini
- `tests/Unit/Person3/PaymentExpenseSecurityUnitTest.php` — `TC-PAY-001`..`TC-PAY-012`
- `tests/Feature/Person3/PaymentExpenseSettingsApiTest.php` — `TC-PAY-013`..`TC-PAY-022`
- `tests/Feature/Person3/SecurityBoundaryTest.php` — `TC-PAY-039`..`TC-PAY-042`
- `tests/E2E/tests/person3.ui.spec.ts` — `TC-PAY-023`..`TC-PAY-032`
- `tests/E2E/tests/person3.system.spec.ts` — `TC-PAY-033`..`TC-PAY-038`
- `tests/E2E/helpers/seed-person3.php` & `query-person3.php` — Senaryo bazlı SQLite seed ve doğrulama yardımcıları
- `tests/E2E/playwright-report/index.html` — Playwright Etkileşimli HTML Raporu
- `docs/evidence/TC-PAY-023.png` .. `TC-PAY-038.png` — Tüm 16 UI ve Sistem testine ait ekran görüntüleri

---

## 3. Tam İzlenebilirlik Matrisi (42 Test Senaryosu)

### 3.1 Birim Testleri (`TC-PAY-001` – `TC-PAY-012`)

| Test ID | Gereksinim / Test Tanımı | Teknik | Durum | Gerçekleşen Sonuç | Hata Kodu |
|---|---|---|:---:|---|---|
| **TC-PAY-001** | Kısmi ödeme sonrası kalan borç (`due_amount`) hesabı (`1500 - 600`) | Matematiksel Formül | PASS | `due_amount = 90000`, `paid_status = PARTIALLY_PAID` | — |
| **TC-PAY-002** | Fazla ödeme engelleme mantığı (`501 > 500`) | Mantık Kuralı | FAIL | `PaymentRequest::rules()` içinde `amount <= due_amount` kuralı yok (`validator->fails() = false`) | `DEF-001` |
| **TC-PAY-003** | Çoklu para birimi çapraz kur dönüştürücü (`100 EUR × 1.08`) | Kur Dönüşümü | PASS | `base_amount = 10800` (`108.00 USD`), `exchange_rate = 1.08` | — |
| **TC-PAY-004** | Gider (`Expense`) vergi dahil/hariç net tutar hesabı (`118 TL, %18`) | Matematiksel Formül | FAIL | `Expense` modeli ve `expenses` tablosunda vergi desteği/formülü bulunmuyor | `DEF-002` |
| **TC-PAY-005** | Kategori bazlı toplam gider agregasyonu ("Ofis": `100+250+150`) | Agregasyon Testi | PASS | `Expense::expensesAttributes()` -> `expenses_count = 3`, `total_amount = 50000` | — |
| **TC-PAY-006** | Ödeme seri numarası otomatik artışı (`PAY-000045` -> `PAY-000046`) | Seri No Mantığı | PASS | `SerialNumberFormatter::getNextNumber()` -> `PAY-000046` | — |
| **TC-PAY-007** | Ödeme yöntemi geçerlilik kontrolü (`Bank Transfer` vs `Fake`) | ECP | FAIL | `PaymentRequest` `payment_method_id` için yalnızca `nullable` kontrolü yapar; `'Fake'` geçiyor | `DEF-003` |
| **TC-PAY-008** | Para birimi basamak formatlayıcı (`JPY:0`, `USD:2`, `100.50`) | Formatlama | PASS | `format_money_pdf()` -> JPY: `¥101`, USD: `$100.50` | — |
| **TC-PAY-009** | VKN (10 hane) / TCKN (11 hane) format kontrolü | Algoritma Testi | FAIL | `Company` modeli ve `CompanyRequest` üzerinde VKN/TCKN alanı ve validasyonu yok | `DEF-004` |
| **TC-PAY-010** | Gider makbuzu MIME filtresi (yalnızca `image/*` ve `application/pdf`) | Whitelist Kontrol | FAIL | `.pdf`/`.png` geçti, `.exe` engellendi; ancak `.docx`/`.xlsx`/`.pptx` kabul edildi | `DEF-005` |
| **TC-PAY-011** | Bouncer / RBAC yetki kontrol fonksiyonu (`Accountant` fatura silme) | Yetki Matrisi | PASS | `can('delete-invoice') = false`, `InvoicePolicy::delete = false` | — |
| **TC-PAY-012** | Net Kar/Zarar hesaplama (`10.000 - 4.000 = 6.000`) | Agregasyon Formülü | PASS | `DashboardController` -> `total_net_income = 600000` | — |

### 3.2 API & Entegrasyon Testleri (`TC-PAY-013` – `TC-PAY-022`)

| Test ID | Gereksinim / Test Tanımı | Teknik | Durum | Gerçekleşen Sonuç | Hata Kodu |
|---|---|---|:---:|---|---|
| **TC-PAY-013** | `POST /api/v1/payments` — Tam ödeme (`1000 / 1000`) | Entegrasyon | PASS | HTTP `200`, fatura `PAID` (`COMPLETED`), `due_amount = 0` | — |
| **TC-PAY-014** | `POST /api/v1/payments` — Kısmi ödeme (`400 / 1000`) | Entegrasyon | PASS | HTTP `200`, fatura `PARTIALLY_PAID`, `due_amount = 60000` | — |
| **TC-PAY-015** | `POST /api/v1/payments` — Fazla ödeme (`700 > 500`) | Sınır / Validasyon | FAIL | Beklenen HTTP `422`, gerçekleşen HTTP `200` (fazla ödeme DB'ye yazıldı) | `DEF-001` |
| **TC-PAY-016** | `GET /api/v1/payments?payment_method_id=1` — Filtreleme | API Filtreleme | PASS | HTTP `200`, yalnızca seçili ödeme yöntemine ait kayıtlar döndü | — |
| **TC-PAY-017** | `DELETE /api/v1/payments/{id}` — Ödeme iptali ve iade | Veri Geri Alma | FAIL | HTTP `500` (`BadMethodCallException: PaymentsController::destroy does not exist`) | `DEF-006` |
| **TC-PAY-018** | `POST /api/v1/expenses` — Gider ve makbuz görseli yükleme | Multipart API | PASS | HTTP `201`, `expenses` ve `media` (`receipts`) tablolarına yazıldı | — |
| **TC-PAY-019** | `GET /api/v1/expenses?from_date=...&to_date=...` | API Raporlama | PASS | HTTP `200`, yalnızca tarih aralığındaki giderler döndü | — |
| **TC-PAY-020** | `POST /api/v1/company/settings` — Ayar güncelleme | API Güncelleme | PASS | HTTP `200`, `company_settings` tablosunda para birimi ve tarih formatı güncellendi | — |
| **TC-PAY-021** | `POST /api/v1/tax-types` — Yeni vergi (`ÖTV`, `%20`) | Entegrasyon | PASS | HTTP `201`, `tax_types` tablosuna eklendi | — |
| **TC-PAY-022** | `POST /api/v1/payment-methods` — Yeni ödeme yöntemi (`Stripe Online`) | Entegrasyon | PASS | HTTP `201`, `payment_methods` tablosuna eklendi ve listede doğrulandı | — |

### 3.3 UI & E2E Testleri (`TC-PAY-023` – `TC-PAY-032`)

| Test ID | Gereksinim / Test Tanımı | Teknik | Süre | Durum | Gerçekleşen Sonuç | Kanıt | Hata Kodu |
|---|---|---|---:|:---:|---|---|---|
| **TC-PAY-023** | Faturadan "Ödeme Ekle" modalı açılması ve otomatik bakiye | UI Entegrasyon | 18.7s | FAIL | Kalan borç (`$ 1,000.00`) otomatik doldu ancak modal yerine `/admin/payments/1/create` sayfasına yönlendirildi | [TC-PAY-023.png](./evidence/TC-PAY-023.png) | `DEF-007` |
| **TC-PAY-024** | Ödeme formunda aşırı tutar girildiğinde inline hata | UI Validasyon | 18.2s | PASS | Kırmızı çerçeve ve `"Entered Payment is more than due amount of this invoice."` anlık göründü | [TC-PAY-024.png](./evidence/TC-PAY-024.png) | — |
| **TC-PAY-025** | Ödeme yöntemi ve Flatpickr tarih seçici | UI Bileşen | 18.7s | PASS | Flatpickr takvim seçimi ve `Bank Transfer` seçimi forma ve DB'ye aktarıldı | [TC-PAY-025.png](./evidence/TC-PAY-025.png) | — |
| **TC-PAY-026** | Gider makbuzu Drag & Drop önizleme ve dosya adı | Dosya Yükleme UI | 16.6s | FAIL | Önizleme görseli (`<img>`) göründü ancak dosya adı (`receipt.png`) ekranda gösterilmedi | [TC-PAY-026.png](./evidence/TC-PAY-026.png) | `DEF-008` |
| **TC-PAY-027** | Dashboard özet kartlarının doğruluğu | E2E Dashboard | 15.9s | PASS | `Amount Due`, `Sales`, `Receipts`, `Expenses`, `Net Income` kartları DB ile birebir uyumlu | [TC-PAY-027.png](./evidence/TC-PAY-027.png) | — |
| **TC-PAY-028** | Dashboard Chart.js grafiğinin tarih filtresi ile çizimi | UI Grafik | 16.6s | PASS | `Previous year` / `This year` seçiminde API ve Chart.js grafiği anlık güncellendi | [TC-PAY-028.png](./evidence/TC-PAY-028.png) | — |
| **TC-PAY-029** | Para birimi TRY (`₺`) seçimi ve önizleme | UI Ayarlar | 17.0s | FAIL | `PreferencesSetting.vue:24` Currency alanı sabit `disabled`, önizleme yok, TRY sembolü `'TL '` | [TC-PAY-029.png](./evidence/TC-PAY-029.png) | `DEF-009` |
| **TC-PAY-030** | Kullanıcı yönetimi ekranında `Accountant` rolü atama | UI Yetki | 17.5s | FAIL | Rol DB'ye atandı ancak `/admin/users` tablosunda rol sütunu/etiketi yok | [TC-PAY-030.png](./evidence/TC-PAY-030.png) | `DEF-010` |
| **TC-PAY-031** | Ödeme makbuzu `"Download Receipt"` PDF indirme butonu | Dosya İndirme | 16.5s | FAIL | Ödeme detay ekranında indirme butonu yok (yalnızca `Send Payment Receipt` ve `Copy PDF Url`) | [TC-PAY-031.png](./evidence/TC-PAY-031.png) | `DEF-011` |
| **TC-PAY-032** | Giderler tablosunda `"Yemek"` kategorisiyle anlık filtreleme | Tablo Filtreleme | 17.7s | PASS | `"Yemek"` seçildiğinde yalnızca yemek giderleri listelendi, `"Ulaşım"` gizlendi | [TC-PAY-032.png](./evidence/TC-PAY-032.png) | — |

### 3.4 Sistem & İş Mantığı (Lifecycle) Testleri (`TC-PAY-033` – `TC-PAY-038`)

| Test ID | Gereksinim / Test Tanımı | Teknik | Süre | Durum | Gerçekleşen Sonuç | Kanıt | Hata Kodu |
|---|---|---|---:|:---:|---|---|---|
| **TC-PAY-033** | İki aşamalı kısmi tahsilat döngüsü (`300 + 700 = 1000`) | İş Akışı | 40.6s | PASS | `UNPAID -> PARTIALLY_PAID (700) -> PAID (0)` geçişi UI ve DB'de doğrulandı | [TC-PAY-033.png](./evidence/TC-PAY-033.png) | — |
| **TC-PAY-034** | İki faturanın (`500` & `1000`) ayrı ödemelerle dengelenmesi | Finansal Akış | 33.7s | PASS | Müşteri borcu `$ 1,500.00 -> $ 1,000.00 -> $ 0.00` sıfırlandı | [TC-PAY-034.png](./evidence/TC-PAY-034.png) | — |
| **TC-PAY-035** | Ödeme silindiğinde faturanın tekrar borçlanması (Rollback) | Rollback | 26.7s | FAIL | Fatura `UNPAID` & `due_amount=100000` oldu ancak `base_due_amount=0` kaldığından Dashboard `Amount Due` `$ 0.00` gösterdi | [TC-PAY-035.png](./evidence/TC-PAY-035.png) | `DEF-012` |
| **TC-PAY-036** | Eklenen giderin (`2000`) Dashboard kar/zarar hesabına yansıması | Entegre Akış | 26.8s | PASS | `Net Income` `$ 5,000.00` -> `$ 3,000.00` anlık güncellendi | [TC-PAY-036.png](./evidence/TC-PAY-036.png) | — |
| **TC-PAY-037** | Çapraz kurlu ödeme (`100 EUR @ 1.10 USD`) şirket defteri mutabakatı | Finansal Dönüşüm | 23.3s | PASS | `base_amount = 11000 USD`, `Sales = $ 100.00`, `Receipts = $ 110.00` (`+$ 10.00` kur farkı) | [TC-PAY-037.png](./evidence/TC-PAY-037.png) | — |
| **TC-PAY-038** | Ödeme kaydedildiğinde otomatik makbuz postalama (`SendPaymentMail`) | Arka Plan İşi | 21.4s | FAIL | Otomatik bildirim ayarı yok ve `Payment::createPayment()` e-posta göndermiyor | [TC-PAY-038.png](./evidence/TC-PAY-038.png) | `DEF-013` |

### 3.5 Güvenlik & Sınır Değer Testleri (`TC-PAY-039` – `TC-PAY-042`)

| Test ID | Gereksinim / Test Tanımı | Teknik | Durum | Gerçekleşen Sonuç | Hata Kodu |
|---|---|---|:---:|---|---|
| **TC-PAY-039** | BVA: `0.00` ve `-50.00` ödeme tutarı reddi | BVA | FAIL | İkisi de HTTP `200` döndü; `-5000` fatura borcunu `$ 1,000.00` -> `$ 1,050.00` yaptı | `DEF-014` |
| **TC-PAY-040** | RBAC: `Accountant` rolünün şirket ayarlarını değiştirmesi engeli | Yetki Matrisi | PASS | `POST /api/v1/company/settings` -> **HTTP 403 Forbidden** | — |
| **TC-PAY-041** | Zararlı dosya yükleme engeli (`shell.php`, `trojan.exe`) | Dosya Güvenliği | PASS | İki dosya da `attachment_receipt` validasyonu ile **HTTP 422** döndü | — |
| **TC-PAY-042** | Multi-Tenancy: Başka firmanın gider raporu ve verisine erişim | IDOR / Güvenlik | PASS | Şirket B raporu **HTTP 403**; sahte `company` header/query ile API Şirket A'ya izole | — |

---

## 4. Hata Kataloğu Özeti (IEEE 829)

| Hata ID | Önem | İlişkili Test(ler) | Kök Neden (Dosya & Satır) | Kısa Açıklama |
|---|:---:|---|---|---|
| **DEF-001** | **Critical** | `TC-PAY-002`, `TC-PAY-015` | `app/Http/Requests/PaymentRequest.php:39-41`, `app/Models/Payment.php:149-154`, `app/Models/Invoice.php:680-695` | Backend'de fazla ödeme validasyonu yok; `changeInvoiceStatus()` hatası yutularak ödeme HTTP 200 ile kaydediliyor. |
| **DEF-014** | **Critical** | `TC-PAY-039` | `app/Http/Requests/PaymentRequest.php:39-41`, `app/Models/Invoice.php:680-686` | `0.00` ve `-50.00` ödemeler HTTP 200 ile kabul ediliyor; negatif tutar `due_amount` değerini artırıyor. |
| **DEF-012** | **Critical** | `TC-PAY-035` | `app/Models/Payment.php:248`, `app/Http/Controllers/V1/Admin/Dashboard/DashboardController.php:138-143` | `Payment::deletePayments()` `due_amount` geri yüklerken `base_due_amount` alanını `0` bırakıyor; Dashboard `Amount Due` `$ 0.00` gösteriyor. |
| **DEF-006** | **High** | `TC-PAY-017` | `routes/api.php:334`, `app/Http/Controllers/V1/Admin/Payment/PaymentsController.php` | `apiResource('payments')` `DELETE /api/v1/payments/{id}` rotasını kaydetmesine karşın `destroy()` metodu yok (HTTP 500). |
| **DEF-013** | **High** | `TC-PAY-038` | `app/Models/Payment.php:145-187`, `resources/scripts/admin/views/settings/NotificationsSetting.vue` | Ödeme kaydında otomatik `SendPaymentMail` gönderimi ve ilgili bildirim ayarı mevcut değil. |
| **DEF-002** | **Medium** | `TC-PAY-004` | `app/Models/Expense.php`, `database/migrations/2018_11_02_133956_create_expenses_table.php` | Gider modülünde vergi sütunu/ilişkisi ve vergi dahil net tutar ayrıştırma fonksiyonu yok. |
| **DEF-003** | **Medium** | `TC-PAY-007` | `app/Http/Requests/PaymentRequest.php:49-51` | `payment_method_id` için `integer`/`exists:payment_methods,id` kuralı yok (`'Fake'` geçiyor). |
| **DEF-004** | **Medium** | `TC-PAY-009` | `app/Http/Requests/CompanyRequest.php:25-39` | Şirket ayarlarında VKN/TCKN alanı ve 10/11 hane doğrulama kuralı yok. |
| **DEF-005** | **Medium** | `TC-PAY-010` | `app/Http/Requests/ExpenseRequest.php:54-59`, `app/Http/Requests/UploadExpenseReceiptRequest.php:30` | `ExpenseRequest` Office dosyalarını (`doc,docx,xls,xlsx,ppt,pptx`) kabul ederek sıkı whitelist gereksinimini ihlal ediyor. |
| **DEF-009** | **Medium** | `TC-PAY-029` | `resources/scripts/admin/views/settings/PreferencesSetting.vue:24`, `database/seeders/CurrenciesTableSeeder.php:369` | Tercihler sayfasında para birimi alanı hardcoded `disabled`, önizleme yok ve TRY sembolü `'TL '`. |
| **DEF-011** | **Medium** | `TC-PAY-031` | `resources/scripts/admin/views/payments/View.vue`, `PaymentIndexDropdown.vue`, `DownloadPaymentPdfController.php` | Ödeme detay ekranında `"Download Receipt"` butonu yok; `DownloadPaymentPdfController` rotaya bağlı değil. |
| **DEF-007** | **Low** | `TC-PAY-023` | `resources/scripts/admin/views/invoices/View.vue:264-276` | `"Record Payment"` modal açmak yerine tam sayfa yönlendirmesi yapıyor (bakiye otomatik dolumu çalışıyor). |
| **DEF-008** | **Low** | `TC-PAY-026` | `resources/scripts/components/base/BaseFileUploader.vue:299-350` | Resim makbuzlarında önizleme görünüyor ancak dosya adı yalnızca resim-dışı `v-else` bloğunda render ediliyor. |
| **DEF-010** | **Low** | `TC-PAY-030` | `resources/scripts/admin/views/users/Index.vue:220-249` | Kullanıcılar tablosunda `Role` sütunu/etiketi bulunmuyor. |
| **BONUS-01** | **Medium** | Statik İnceleme | `app/Models/Payment.php:438` | `'{PAYMENT_AMOUNT}' => $this->reference_number` eşleme hatası (makbuz e-postasında tutar yerine referans numarası basılıyor). |

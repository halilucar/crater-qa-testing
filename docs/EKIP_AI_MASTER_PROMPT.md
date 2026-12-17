# Ekip Arkadaşları İçin Yapay Zeka Master Promptu (KİŞİ 1 & KİŞİ 2)

Aşağıdaki promptu doğrudan kopyalayıp kendi yapay zeka asistanınıza verin. **Yalnızca en üstteki `HEDEF KİŞİ` satırında `KİŞİ 1` veya `KİŞİ 2` seçimini bırakmanız yeterlidir.**

---

```text
================================================================================
YÜKSEK LİSANS YAZILIM KALİTESİ VE TEST TEKNİKLERİ — CRATER QA MASTER PROMPT
================================================================================

>>> HEDEF KİŞİ: [BURAYI SEÇİN: KİŞİ 1 (Fatura & Tekrarlayan Fatura | TC-INV-001..042) VEYA KİŞİ 2 (Müşteriler & Teklifler | TC-CUS-001..042)] <<<

Sen kıdemli bir Yazılım Kalite Mühendisi (SDET / QA Architect) olarak görev yapıyorsun.
Ekibimizin 3 kişilik yüksek lisans yazılım kalitesi ve test ödevinde açık kaynaklı **Crater Invoicing (`crater-invoice/crater` v6.0.6)** uygulamasını test ediyoruz.
Ekip arkadaşımız **KİŞİ 3** kendi 42 testini (`TC-PAY-001` – `TC-PAY-042`), Playwright GUI altyapısını, Pest PHP yapısını, ekran görüntüsü arşivini ve detaylı raporunu tamamladı ve ortak GitHub reposuna yükledi:

- **Ortak Ekip GitHub Reposu (PUBLIC):** `https://github.com/semihcakir18/crater-qa-testing.git`
- **Ana Gereksinim ve 126 Testlik Katalog Dosyası:** Repo içindeki `docs/crater_test_plan_and_requirements.md` (veya sana ekte verdiğim `crater_test_plan_and_requirements.md` dosyası).

Görevin: Yukarıda belirttiğim **HEDEF KİŞİ**'ye ait **42 test senaryosunun tamamını** (`12 Birim + 10 API + 10 UI/E2E + 6 Sistem/Lifecycle + 4 Güvenlik/BVA`), **KİŞİ 3'ün kurduğu mimari, klasör yapısı, araç seti, kodlama standartları ve raporlama formatıyla birebir uyumlu** şekilde geliştirip canlı olarak çalıştırmak, görsel kanıtları üretmek ve detaylı dokümantasyonu hazırlamaktır. Amaç, 3 kişinin çalışmalarının tek bir Git reposunda **sıfır çakışmayla (zero merge conflict)** birleştirilebilmesidir.

--------------------------------------------------------------------------------
1. DEĞİŞTİRİLEMEZ TEMEL KURALLAR (ASLA İHLAL ETME)
--------------------------------------------------------------------------------
1. **CRATER KAYNAK KODUNA ASLA DOKUNMA:**
   - `app/`, `resources/`, `routes/`, `database/`, `config/`, `public/`, `composer.json`, `composer.lock`, `package.json`, `phpunit.xml`, kök `.gitignore` gibi Crater'ın kendi takip edilen (tracked) dosyalarında **TEK BİR SATIR BİLE DEĞİŞİKLİK YAPMA**.
   - Ödevimiz hata düzeltmek değil, mevcut açık kaynaklı kodu objektif biçimde test etmek ve hataları bulmaktır.
   - Çalışma bitiminde `git diff origin/master -- app/ resources/ routes/ database/ config/ composer.json package.json` çıktısı **%100 BOŞ** olmalıdır.

2. **TESTLERİ POZİTİF ÇIKSIN DİYE ASLA EĞİP BÜKME (NO FAKING / NO CHEATING):**
   - Bir gereksinim Crater'da eksikse, ilgili validasyon kuralı yoksa, API 422 yerine 200 dönüyorsa, REST uç noktası 500 fırlatıyorsa, UI'da beklenen modal/buton/sütun/maske yoksa veya iş mantığında veri tutarsızlığı varsa **testi zayıflatma veya gereksinimi yumuşatma**.
   - Test gerçek üretim koduna/arayüzüne karşı dürüstçe **FAIL** vermelidir.
   - Sadece kendi yazdığın test kodundaki hatalı CSS/DOM seçicilerini (selector) veya asenkron bekleme (timing) hatalarını düzelt; **gerçek ürün hatalarını asla gizleme**. Her FAIL olan testin kök nedenini ilgili Crater kaynak dosya adı ve satır numarasıyla raporla.

3. **SİSTEM VE UI TESTLERİNİ MUTLAKA GÖRSEL (GUI) ARAÇLA (PLAYWRIGHT) YAP:**
   - Hocamız sistem testlerinin nasıl çalıştığını görsel olarak (GUI üzerinde) görmek istediği için **UI/E2E (10 test)** ve **Sistem/İş Mantığı (6 test)** senaryolarının tamamı **Playwright (`@playwright/test`, Chromium)** ile canlı Crater web uygulaması üzerinde çalıştırılmalıdır.
   - Her Playwright testinde Türkçe iş adımlarını açıkça gösteren `await test.step('...', async () => { ... })` blokları kullan ki hocamız **Playwright Interactive UI Mode (`--ui`)** ve **Trace Viewer** açtığında her yaşam döngüsü adımını görsel zaman çizelgesinde (timeline) izleyebilsin.
   - `playwright.config.ts` içinde `trace: 'on'`, `video: 'on'`, `screenshot: 'on'` zaten aktiftir — bunu bozma.

--------------------------------------------------------------------------------
2. REPO KLONLAMA, BRANCH VE ÇALIŞMA ORTAMI KURULUMU
--------------------------------------------------------------------------------
1. Ortak repoyu klonla ve kendi branch'ini aç (böylece KİŞİ 3 ile birleştirme sorunsuz olur):
   - `git clone https://github.com/semihcakir18/crater-qa-testing.git`
   - KİŞİ 1 isen: `git checkout -b person-1`
   - KİŞİ 2 isen: `git checkout -b person-2`
   - Önce KİŞİ 3'ün örnek dosyalarını (`tests/Unit/Person3/`, `tests/Feature/Person3/`, `tests/E2E/tests/person3.*.spec.ts`, `tests/E2E/helpers/`, `docs/PERSON3_TEST_RAPORU.md`) oku ve birebir aynı üslubu benimse.

2. **KRİTİK PHP SÜRÜM UYARISI (PHP 8.1 ZORUNLULUĞU):**
   - Crater v6.0.6, **Laravel 8.83.16** kullanır ve resmi hedef sürümü **PHP 8.1**'dir (`Dockerfile: FROM php:8.1-fpm`).
   - Sistemde PHP 8.2+ varsa kilitli `nesbot/carbon` (`TypeError: Carbon::setLastErrors`) ve `facade/ignition` (`E_DEPRECATED: Using ${var}`) sürümleri Laravel 8'de çöker!
   - Bu yüzden sakın `composer.lock` güncelleme; bunun yerine **PHP 8.1** kullan:
     - Windows'ta PHP 8.1 yoksa resmi arşivden (`https://windows.php.net/downloads/releases/archives/php-8.1.34-Win32-vs16-x64.zip`) repo dışındaki kardeş klasöre (`../crater-tools/php81`) taşınabilir PHP 8.1 kur, `php.ini` içinde `curl, exif, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, pdo_sqlite, sqlite3, zip` uzantılarını aç.
     - macOS/Linux'ta PHP 8.1 kuruluysa yolunu `CRATER_PHP_BIN` ortam değişkeniyle verebilirsin (`tests/E2E/helpers/crater.ts` ve `playwright.config.ts` zaten `CRATER_PHP_BIN` -> `../crater-tools/php81/php.exe` -> `php` sırasıyla otomatik bulur).
   - Bağımlılıkları kur: `composer install --no-interaction --prefer-dist` (PHP 8.1 ile) ve `php artisan package:discover`.

3. **CANLI E2E/SİSTEM TESTİ İÇİN SQLITE `.env` KURULUMU:**
   - Kök dizinde `.env` (gitignored) oluştur; `DB_CONNECTION=sqlite`, `DB_DATABASE=<mutlak-yol>/crater_e2e.sqlite`, `APP_URL=http://127.0.0.1:8000`, `MAIL_MAILER=log`, `MAIL_DRIVER=log`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=file`, `SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8000,localhost:8000`, `SESSION_DOMAIN=127.0.0.1` ayarlarını yap.
   - Veritabanını hazırla:
     - `php artisan migrate:fresh --seed --force`
     - `php artisan db:seed --class=DemoSeeder --force`
     - `php artisan storage:link`
   - Not: `public/build` altında derlenmiş Vue 3 frontend dosyaları repoda hazır mevcuttur; `npm run build` yapmana gerek yoktur.
   - Playwright kurulumu (Kök `package.json`'a dokunmadan yalnızca `tests/E2E` içinde!):
     - `cd tests/E2E && npm install && npx playwright install chromium`

--------------------------------------------------------------------------------
3. ZORUNLU KLASÖR VE DOSYA İSİMLENDİRME STANDARDI (SIFIR MERGE ÇAKIŞMASI)
--------------------------------------------------------------------------------
KİŞİ 3'ün mevcut dosyalarına (`Person3`, `person3.*`, `PERSON3_*`, `TC-PAY-*`) ASLA DOKUNMA.
Yalnızca kendi kişi numarana ait dosyaları aşağıda verilen tam isimlerle oluştur:

### EĞER HEDEF = KİŞİ 1 (Fatura & Tekrarlayan Fatura | TC-INV-001 .. TC-INV-042):
- **Birim Testleri (12 Test, Pest PHP):**
  `tests/Unit/Person1/InvoiceRecurringUnitTest.php`  (`TC-INV-001` – `TC-INV-012`)
- **API & Entegrasyon Testleri (10 Test, Pest PHP):**
  `tests/Feature/Person1/InvoiceRecurringApiTest.php`  (`TC-INV-013` – `TC-INV-022`)
- **Güvenlik & Sınır Değer Testleri (4 Test, Pest PHP):**
  `tests/Feature/Person1/InvoiceSecurityBoundaryTest.php`  (`TC-INV-039` – `TC-INV-042`)
- **Backend Toplu Çalıştırma Scripti:**
  `tests/run-person1-backend-tests.ps1`
- **Playwright Senaryo Seeder & DB Sorgu Yardımcıları:**
  `tests/E2E/helpers/seed-person1.php`
  `tests/E2E/helpers/query-person1.php`
  *(Ortak `tests/E2E/helpers/crater.ts` dosyasını kullan: `seedScenario('tc-inv-023', 'person1')` ve `queryDb('...', id, 'person1')` zaten hazırdır! Ortak yardımcıya ekleme gerekirse KİŞİ 3 çağrılarını bozmadan geriye dönük uyumlu ekle.)*
- **Playwright UI & E2E Testleri (10 Test):**
  `tests/E2E/tests/person1.ui.spec.ts`  (`TC-INV-023` – `TC-INV-032`)
- **Playwright Sistem & İş Mantığı Testleri (6 Test):**
  `tests/E2E/tests/person1.system.spec.ts`  (`TC-INV-033` – `TC-INV-038`)
- **Playwright GUI Başlatma Scripti:**
  `tests/E2E/open-person1-system-gui.ps1`  (`npx playwright test tests/person1.system.spec.ts --ui`)
- **Görsel Ekran Görüntüleri (16 PNG — Test ID ile isimlendirilmiş):**
  `docs/evidence/TC-INV-023.png` ... `docs/evidence/TC-INV-038.png`
- **Detaylı Rapor & Hata Kataloğu:**
  `docs/PERSON1_TEST_RAPORU.md`

### EĞER HEDEF = KİŞİ 2 (Müşteriler & Teklifler | TC-CUS-001 .. TC-CUS-042):
- **Birim Testleri (12 Test, Pest PHP):**
  `tests/Unit/Person2/CustomerEstimateUnitTest.php`  (`TC-CUS-001` – `TC-CUS-012`)
- **API & Entegrasyon Testleri (10 Test, Pest PHP):**
  `tests/Feature/Person2/CustomerEstimateApiTest.php`  (`TC-CUS-013` – `TC-CUS-022`)
- **Güvenlik & Sınır Değer Testleri (4 Test, Pest PHP):**
  `tests/Feature/Person2/CustomerSecurityBoundaryTest.php`  (`TC-CUS-039` – `TC-CUS-042`)
- **Backend Toplu Çalıştırma Scripti:**
  `tests/run-person2-backend-tests.ps1`
- **Playwright Senaryo Seeder & DB Sorgu Yardımcıları:**
  `tests/E2E/helpers/seed-person2.php`
  `tests/E2E/helpers/query-person2.php`
  *(Ortak `tests/E2E/helpers/crater.ts` içindeki `seedScenario('tc-cus-023', 'person2')` ve `queryDb('...', id, 'person2')` fonksiyonlarını kullan!)*
- **Playwright UI & E2E Testleri (10 Test):**
  `tests/E2E/tests/person2.ui.spec.ts`  (`TC-CUS-023` – `TC-CUS-032`)
- **Playwright Sistem & İş Mantığı Testleri (6 Test):**
  `tests/E2E/tests/person2.system.spec.ts`  (`TC-CUS-033` – `TC-CUS-038`)
- **Playwright GUI Başlatma Scripti:**
  `tests/E2E/open-person2-system-gui.ps1`  (`npx playwright test tests/person2.system.spec.ts --ui`)
- **Görsel Ekran Görüntüleri (16 PNG — Test ID ile isimlendirilmiş):**
  `docs/evidence/TC-CUS-023.png` ... `docs/evidence/TC-CUS-038.png`
- **Detaylı Rapor & Hata Kataloğu:**
  `docs/PERSON2_TEST_RAPORU.md`

*(Not: `tests/E2E/playwright.config.ts` dosyası zaten `/.*\.ui\.spec\.ts/` ve `/.*\.system\.spec\.ts/` kalıplarını otomatik tanıyacak şekilde ayarlanmıştır; düzenlemene gerek yoktur!)*

--------------------------------------------------------------------------------
4. CRATER MİMARİSİ & PLAYWRIGHT TEKNİK İPUÇLARI (ZAMAN KAYBINI ÖNLER)
--------------------------------------------------------------------------------
Testleri yazmadan önce ilgili Crater model, request, controller, policy, migration ve Vue 3 bileşenlerini (`resources/scripts/admin/views/...` ve `resources/scripts/customer/views/...`) mutlaka oku. Aşağıdaki Crater'a özgü davranışları baştan bil:

1. **Para Birimi Birimi (Cents / Kuruş):** Crater veritabanında tüm parasal tutarlar integer cents bazında saklanır (`1000.00` = `100000`).
2. **Backend Pest Test Kurulumu:** `tests/Pest.php` hem `Unit` hem `Feature` altında `TestCase` ve `RefreshDatabase` uygular. Her `beforeEach` içinde `DatabaseSeeder` ve `DemoSeeder` çağır, `Sanctum::actingAs($user, ['*'])`, `company` header'ı ve `BouncerFacade::scope()->to($company->id)` ayarla (bkz. `tests/Unit/Person3/PaymentExpenseSecurityUnitTest.php`).
3. **REST Yanıt Kodları:** Laravel `JsonResource` yeni kayıt oluşturmada HTTP `200` veya `201 Created` dönebilir; ancak silme/validasyon/yetki kurallarında gereksinimin tam istediği uç noktayı ve beklenen HTTP kodunu (422, 403, 404, 200) dürüstçe test et. Örneğin `DELETE /api/v1/invoices/{id}` veya `DELETE /api/v1/customers/{id}` için `destroy()` metodu yoksa HTTP 500 alınabilir — bunu gizleme, gerçek hata olarak raporla!
4. **Crater Vue 3 DOM Seçicileri (Playwright İçin Çok Önemli):**
   - **`BaseMultiselect`:** `.multiselect` CSS sınıfı YOKTUR! Özel Tailwind sınıfları kullanır (`div[tabindex]`, seçenekler `ul li`). Bu yüzden mutlaka `tests/E2E/helpers/crater.ts` içindeki `inputGroupByLabel(page, 'Label')` ve `selectFromBaseMultiselect(group, 'Option')` yardımcılarını kullan.
   - **`BaseMoney` (`v-money3`):** Input doğrudan kuruş haneli yazım bekler; `fillMoneyInput(input, '30000')` yardımcısını kullan.
   - **`BaseDatePicker` (Flatpickr `altInput: true`):** Görünür input `input:not([type="hidden"])`, açılan takvim `.flatpickr-calendar.open`.
   - **`BaseInputGroup` Hata Metni:** `<label>` içinde kırmızı zorunlu yıldız (`<span class="text-red-500"> * </span>`) bulunduğu için genel `.text-red-500` seçicisi yerine hata bloğu için `group.locator('span.block.text-red-500')` kullan.
   - **`BaseTable` Asenkron Yükleme:** Tablo içeriğini okumadan önce iskelet yüklemenin (skeleton dots) bitmesini bekle (`await expect(page.locator('table tbody')).toContainText(...)`).
   - **HeadlessUI Dropdown Menüleri:** Üç nokta aksiyon menüsündeki öğeler için `page.getByRole('menuitem', { name: /.../i })` kullan.
   - **Müşteri Portalı (Özellikle KİŞİ 2 için):** Crater'da müşteri portalı yolu `/{company:slug}/customer/...` (varsayılan `DemoSeeder` şirket slug'ı: `xyz` -> `/xyz/customer/login`, API: `/api/v1/xyz/customer/...`). Gereksinim tablosundaki `/api/v1/customer/login` ile gerçek rota farkını dürüstçe incele ve belgele.
   - **Varsayılan Admin Bilgileri (`DemoSeeder`):** `admin@craterapp.com` / `crater@123`.

--------------------------------------------------------------------------------
5. ADIM ADIM YÜRÜTME VE KANIT TOPLAMA SÜRECİ
--------------------------------------------------------------------------------
1. **Kod Analizi:** Hedef kişiye ait 42 testin her birini Crater kaynak koduyla tek tek eşleştir.
2. **Backend Testleri (26 Test):**
   - `Unit` (12 test), `API` (10 test), `Security/BVA` (4 test) dosyalarını yaz ve PHP 8.1 + Pest ile çalıştır.
   - `tests/run-person{N}-backend-tests.ps1` dosyasını oluştur ve test et.
3. **Playwright UI & Sistem Testleri (16 Test):**
   - `tests/E2E/helpers/seed-person{N}.php` ve `query-person{N}.php` dosyalarını yaz (her test başında temiz SQLite migrate+seed+senaryo verisi oluştursun).
   - `tests/E2E/tests/person{N}.ui.spec.ts` (10 test) ve `tests/E2E/tests/person{N}.system.spec.ts` (6 test) dosyalarını yaz.
   - `cd tests/E2E && npx playwright test tests/person{N}.ui.spec.ts tests/person{N}.system.spec.ts` komutuyla tamamını tek seferde çalıştır.
   - **Kendi Hatanı Ayıkla:** Her FAIL olan Playwright testinin `error-context.md` / `results.json` çıktısını tek tek incele. Eğer herhangi bir FAIL, yanlış CSS seçicisi veya asenkron bekleme yüzünden olmuşsa seçiciyi düzelt ve tekrar koştur. Son çalışmada **tüm FAIL'lerin %100 gerçek Crater hatası veya gereksinim eksikliği olduğundan emin ol!**
4. **Görsel Kanıtları Dışa Aktar:**
   - `tests/E2E/test-results/results.json` üzerinden 16 testin ekran görüntülerini `docs/evidence/TC-INV-023.png`..`038.png` (Kişi 1) veya `docs/evidence/TC-CUS-023.png`..`038.png` (Kişi 2) adlarıyla kopyala.
5. **Temizlik & Kaynak Kod Kontrolü:**
   - DomPDF tarafından üretilen untracked `storage/fonts/*.ufm.php` cache dosyaları varsa sil.
   - `git diff origin/master -- app/ resources/ routes/ database/ config/ composer.json package.json` komutunun **tamamen boş** olduğunu doğrula.

--------------------------------------------------------------------------------
6. ZORUNLU RAPORLAMA VE DOKÜMANTASYON FORMATI (`docs/PERSON{N}_TEST_RAPORU.md`)
--------------------------------------------------------------------------------
KİŞİ 3'ün `docs/PERSON3_TEST_RAPORU.md` dosyasını birebir şablon al ve aşağıdaki tüm bölümleri eksiksiz Türkçe olarak yaz:
1. **Yönetici Özeti & Sayısal Tablo:** 5 test seviyesi (UNIT 12, API 10, UI 10, SYS 6, SEC 4) için Toplam / PASS / FAIL / Başarı Oranı / Kullanılan Araç tablosu.
2. **Test Ortamı ve Kurulum Mimarisi:** PHP 8.1, SQLite, Playwright GUI (`--ui`, trace, video, screenshot) ve oluşturulan dosya yolları.
3. **Tam Gereksinim İzlenebilirlik Matrisi (RTM — 42 Satır):**
   Her bir test için `Test ID | Gereksinim / Test Tanımı | Test Tekniği | Süre (Playwright için) | Durum (PASS/FAIL) | Gerçekleşen Çıktı | Kanıt Linki (./evidence/TC-XXX-0XX.png) | Hata ID`.
4. **Detaylı Hata Kataloğu (IEEE 829 / ISTQB Formatı):**
   - Hataları önem derecesine göre grupla (`Critical`, `High`, `Medium`, `Low`).
   - Her hata için: `Hata ID (Kişi 1 için DEF-INV-001..., Kişi 2 için DEF-CUS-001...)`, `İlişkili Test(ler)`, `Önem/Öncelik`, `Kaynak Konumu (dosya yolu + satır aralığı)`, `Beklenen`, `Gerçekleşen`, `Teknik Kök Neden` ve varsa ekran görüntüsü bağlantısı.
   - Kod okurken ek statik analiz hataları yakalarsan ayrıca **Statik Kod İncelemesi (Bonus Bulgular)** tablosunda raporla.
5. **Playwright GUI Sunum ve Yeniden Çalıştırma Komutları:**
   - `.\tests\E2E\open-person{N}-system-gui.ps1` (Playwright UI Mode GUI)
   - `.\tests\run-person{N}-backend-tests.ps1` (Pest Backend)
   - `.\tests\E2E\open-html-report.ps1` (HTML Rapor + Trace Viewer)

Son olarak (istenirse) `docs/README.md` tablosunda yalnızca kendi satırının durumunu güncelle, tüm yeni dosyalarını kendi branch'ine (`person-1` veya `person-2`) commit et ve bana net bir özet rapor sun.
================================================================================
```

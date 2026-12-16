# Crater Açık Kaynak Fatura & Muhasebe Sistemi
## Yüksek Lisans Yazılım Kalitesi ve Test Teknikleri Dersi - Kapsamlı Test Planı ve Gereksinim Kataloğu

---

### 1. Giriş ve Proje İncelemesi (Architecture & Context)

**Crater Invoicing** (`crater-invoice/crater`), küçük işletmeler ve serbest çalışanlar için geliştirilmiş, tam özellikli açık kaynaklı bir faturalama ve muhasebe yönetim platformudur.

- **Backend Mimarisi:** PHP 8 / Laravel 8, Eloquent ORM, Laravel Sanctum (Token Authentication), Spatie Media Library, DomPDF.
- **Frontend Mimarisi:** Vue 3 (Composition & Options API), Pinia (State Management), Vue Router 4, TailwindCSS, Vuelidate (Form Validation), Chart.js.
- **Test Altyapısı:** Pest PHP & PHPUnit (Mevcut testler `tests/Feature` ve `tests/Unit` altında yer almaktadır).

#### Test Kapsamı ve Modül Seçim Stratejisi
Crater çok katmanlı ve geniş bir kurumsal sistemdir (Modüller, Webhook'lar, Yedekleme sürücüleri, Çoklu dosya diskleri vb.). Bir yüksek lisans projesinde sistemin rastgele yerlerini dağınık test etmek yerine, **iş kritik çekirdek süreçleri (Core Business Pillars)** kapsama alınmıştır:
1. **Sütun 1: Fatura ve Tekrarlayan Fatura Motoru (Invoices & Recurring Invoices)**
2. **Sütun 2: Müşteriler ve Teklif Yönetimi (Customers & Estimates)**
3. **Sütun 3: Ödemeler, Giderler, Finansal Ayarlar ve RBAC (Payments, Expenses, Settings & Security)**

---

### 2. Kullanılan Test Seviyeleri ve Test Tasarım Teknikleri

Projede uluslararası test standartları (ISTQB / ISO 29119) benimsenmiştir:

| Kısaltma | Test Seviyesi / Türü | Odak Noktası |
|---|---|---|
| **UNIT** | Birim Testi | İzole edilmiş metodlar, matematiksel formüller, para birimi yuvarlama, string formatlayıcılar |
| **API** | Entegrasyon / REST API Testi | HTTP istek-cevap döngüsü, DB durum doğrulaması (`assertDatabaseHas`), durum kodları (200, 201, 422, 403) |
| **UI** | UI & Uçtan Uca (E2E) Testi | Vue 3 bileşen etkileşimi, reaktivite, form validasyonları, kullanıcı akışları (Cypress/Playwright) |
| **SYS** | Sistem & İş Mantığı (Lifecycle) | Durum makineleri (State Machines), faturanın tekliften ödemeye uzanan yaşam döngüsü, arka plan işleri |
| **SEC** | Güvenlik & Sınır Değer (Boundary) | Multi-tenant veri izolasyonu, IDOR, XSS, rol bazlı yetkilendirme (RBAC), sınır değer analizleri |

#### Uygulanan Test Tasarım Teknikleri:
- **BVA (Boundary Value Analysis):** Sınır Değer Analizi (Örn: 0.00 TL, negatif tutar, %100 iskonto sınırı).
- **ECP (Equivalence Class Partitioning):** Eşdeğerlik Bölümleme (Geçerli/geçersiz e-posta, farklı vergi oranları).
- **STT (State Transition Testing):** Durum Geçiş Testleri (`DRAFT -> SENT -> VIEWED -> PAID -> OVERDUE`).
- **DT (Decision Table Testing):** Karar Tablosu (İndirim türü + Vergi bileşimi + Para birimi matrisi).
- **RBAC (Role-Based Access Control):** Yetki Matrisi Testleri (Admin, Accountant, Customer izolasyonu).

---

### 3. Ekip İçi Adil İş Bölümü Matrisi (3 Kişilik Eşit Dağılım)

Her grup üyesine **tam olarak 42 adet test**, test türlerine göre dengeli bir şekilde paylaştırılmıştır:

| Test Türü | Kişi 1 (Fatura Motoru) | Kişi 2 (Müşteri & Teklif) | Kişi 3 (Ödeme & Güvenlik) | TOPLAM |
|---|:---:|:---:|:---:|:---:|
| **Birim Testleri (Unit)** | 12 | 12 | 12 | **36** |
| **API & Entegrasyon (API)** | 10 | 10 | 10 | **30** |
| **UI & E2E Testleri (UI)** | 10 | 10 | 10 | **30** |
| **Sistem / İş Mantığı (SYS)** | 6 | 6 | 6 | **18** |
| **Güvenlik & Sınır Değer (SEC)**| 4 | 4 | 4 | **12** |
| **KİŞİ BAZLI TOPLAM** | **42** | **42** | **42** | **126** |

---

### 4. Kapsamlı Test Kataloğu (126 Test Senaryosu)

---

#### 👤 KİŞİ 1: Fatura ve Tekrarlayan Fatura Modülü (Invoices & Recurring Invoices)

##### Birim Testleri (Unit Tests - 12 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-INV-001** | Kalem toplam tutarı hesaplama doğruluğu | Matematiksel Doğrulama | Fatura kalemi nesnesi | Miktar: 5, Birim Fiyat: 150.00 | Kalem toplamı 750.00 (75000 cents) hesaplanmalıdır. |
| **TC-INV-002** | Yüzdesel indirim (Percentage Discount) hesabı | ECP | Ara toplam: 1000 TL | İndirim oranı: %15 | İndirim tutarı 150 TL, indirimli tutar 850 TL olmalıdır. |
| **TC-INV-003** | Sabit tutarlı indirim (Fixed Amount Discount) | BVA | Ara toplam: 500 TL | Sabit indirim: 100 TL | Genel toplamdan tam 100 TL düşülmelidir. |
| **TC-INV-004** | Tekil vergi (Simple Tax) hesaplama | ECP | Matrah: 1000 TL | KDV oranı: %18 | Vergi tutarı 180 TL olarak hesaplanmalıdır. |
| **TC-INV-005** | Bileşik vergi (Compound Tax) hesaplama | Formül Testi | Matrah: 1000 TL, Vergi 1: %10 | Vergi 2: %5 (Bileşik) | Vergi 2, (1000 + 100) * 0.05 = 55 TL hesaplanmalıdır. |
| **TC-INV-006** | Kuruş yuvarlama ve integer saklama bütünlüğü | BVA / Hassasiyet | 3 basamaklı float sonuç | Tutar: 10.555 TL | Veritabanında cents bazında 1056 olarak saklanmalıdır. |
| **TC-INV-007** | Genel toplam bütünlük denklemi doğrulaması | Formül Doğrulama | Fatura modeli | Subtotal, Discount, Taxes | `Total = Subtotal - Discount + Tax` eşitliği sağlanmalıdır. |
| **TC-INV-008** | Seri numarası formatlayıcı (`SerialNumberFormatter`) | String Parsing | Şablon: `INV-{YYYY}-{NUMBER}` | Yıl: 2026, Sayı: 42, Pad: 5 | Çıktı: `INV-2026-00042` üretilmelidir. |
| **TC-INV-009** | Vade tarihi (due_date) kontrol fonksiyonu | Tarih Mantığı | Fatura tarihi: 15.10.2026 | Vade: 10.10.2026 | Tarih geçmişte olduğundan validasyon hatası vermelidir. |
| **TC-INV-010** | Tekrarlayan fatura `next_date` hesaplama (Aylık) | Cron / Takvim | Başlangıç: 01.01.2026, Ay: Monthly | Cron tetikleme simülasyonu | Bir sonraki tarih 01.02.2026 olarak hesaplanmalıdır. |
| **TC-INV-011** | Tekrarlayan fatura limit kontrolü (Count bazlı) | BVA | Limit: 5 fatura | 5. fatura üretildi | 6. üretim engellenmeli ve durum COMPLETED olmalıdır. |
| **TC-INV-012** | Döviz kuru (Exchange Rate) dönüşüm fonksiyonu | ECP | Fatura tutarı: 100 USD | Kur: 34.50 TRY | Sistem para birimi karşılığı 3450.00 TRY hesaplanmalıdır. |

##### API & Entegrasyon Testleri (10 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-INV-013** | `POST /api/v1/invoices` - Başarılı fatura kaydı | Entegrasyon | Yetkili Admin kullanıcısı | Geçerli müşteri, kalemler ve vergiler | HTTP 200, `invoices` ve `invoice_items` tablolarına kayıt. |
| **TC-INV-014** | `POST /api/v1/invoices` - Zorunlu alan validasyonu | Error Guessing | Eksik payload | `customer_id` ve `items` gönderilmez | HTTP 422 Unprocessable Entity ve alan hata mesajları. |
| **TC-INV-015** | `GET /api/v1/invoices` - Sayfalama ve limit | API Kontratı | Sistemde 50 fatura | `?page=2&limit=15` | HTTP 200, tam 15 kayıt ve meta sayfalama verisi dönmeli. |
| **TC-INV-016** | `GET /api/v1/invoices?status=PAID` - Durum filtresi | API Filtreleme | Çeşitli durumlarda faturalar | `status=PAID` parametresi | Yalnızca ödenmiş faturalar listelenmeli. |
| **TC-INV-017** | `GET /api/v1/invoices/{id}` - İlişkili detay getirme | API Detay | Mevcut fatura ID | Geçerli ID ile istek | HTTP 200, customer, items, taxes ilişkileri yüklü dönmeli. |
| **TC-INV-018** | `PUT /api/v1/invoices/{id}` - Fatura kalem güncelleme | Veri Bütünlüğü | Kayıtlı fatura | Kalem miktarı 2'den 5'e çıkarılır | HTTP 200, toplam tutar ve DB kalem kaydı güncellenmeli. |
| **TC-INV-019** | `DELETE /api/v1/invoices/{id}` - Fatura silme | DB Durum Kontrolü| Mevcut fatura ID | Silme isteği | HTTP 200, fatura silinmeli (Soft delete doğrulaması). |
| **TC-INV-020** | `POST /api/v1/invoices/{id}/send` - E-posta tetikleme | Entegrasyon | Kayıtlı fatura | Fatura gönder endpointi | Mail kuyruğa alınmalı (`SendInvoiceMail` queued event). |
| **TC-INV-021** | `POST /api/v1/recurring-invoices` - Şablon kaydı | Entegrasyon | Yetkili kullanıcı | Tekrarlama sıklığı ve fatura taslağı | HTTP 200, `recurring_invoices` tablosuna kayıt. |
| **TC-INV-022** | `POST /api/v1/recurring-invoices/{id}/status` | Durum Güncelleme| Aktif tekrarlayan fatura | Durum: `PAUSED` | Durum duraklatıldı olarak güncellenmeli. |

##### UI & Uçtan Uca (E2E) Testleri (10 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-INV-023** | Fatura ekranında dinamik satır ekleme/çıkarma | UI Etkileşimi | Fatura oluşturma sayfası | "Yeni Satır Ekle" ve "Sil" butonları | Satır eklenmeli, silinen satır toplamdan düşmelidir. |
| **TC-INV-024** | Reaktif ara toplam güncellemesi (Vue Reactivity)| UI Reaktivite | Fatura formu açık | Miktar inputu değiştirilir | Sayfa yenilenmeden ara toplam anında güncellenmelidir. |
| **TC-INV-025** | İndirim türü seçimi ve dinamik arayüz senkronu | UI Senkronizasyon | Fatura formu | İndirim tipi Yüzde -> Sabit değiştirilir | Giriş maskesi ve toplam hesaplama dinamik değişmelidir. |
| **TC-INV-026** | Çoklu vergi seçimi dropdown ve döküm görünümü | UI Bileşen Testi | Fatura kalemi satırı | Birden fazla vergi seçilir | Kalem yanında ve alt özette vergi adları listelenmelidir. |
| **TC-INV-027** | Müşteri seçildiğinde bilgilerin otomatik dolması | Form Entegrasyonu | Kayıtlı müşteri | Müşteri dropdown'ından müşteri seçilir | Fatura adresi, para birimi otomatik forma yansımalıdır. |
| **TC-INV-028** | Boş form gönderiminde Vuelidate hata gösterimi | Form Doğrulama | Boş fatura formu | "Kaydet" butonuna tıklanır | Zorunlu alanların altında kırmızı hata yazıları çıkmalıdır. |
| **TC-INV-029** | Fatura listesinde anlık arama ve sıralama | Tablo Etkileşimi | Fatura listesi ekranı | Arama kutusuna fatura no yazılır | Tablo sadece aranan faturayı anlık filtrelemelidir. |
| **TC-INV-030** | PDF İndir butonunun dosya indirmeyi tetiklemesi | E2E Dosya İndirme | Fatura detay sayfası | "Download PDF" butonuna tıklanır | Tarayıcı `.pdf` dosya indirmesini başlatmalıdır. |
| **TC-INV-031** | Tekrarlayan fatura frekans seçici etkileşimi | UI Seçici Testi | Tekrarlayan fatura formu | Frekans: Monthly seçilir | Ayın günü seçici bileşeni aktifleşmelidir. |
| **TC-INV-032** | Mobil cihazlarda fatura tablosunun responsive uyumu | Responsive / Görsel| Mobil ekran çözünürlüğü (375px) | Fatura ekranı açılır | Yatay taşma olmamalı, responsive kart/scroll çalışmalıdır. |

##### Sistem & İş Mantığı (Lifecycle) Testleri (6 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-INV-033** | Fatura Durum Makinesi (State Machine) akışı | STT | Taslak fatura | DRAFT -> SENT -> VIEWED | Her adımda faturanın durum alanı sırayla güncellenmelidir. |
| **TC-INV-034** | Günü geçen faturanın OVERDUE durumuna geçişi | Zaman / Durum | Vadesi dünün tarihi olan fatura | Sistem kontrol rutini çalıştırılır | Fatura durumu UNPAID yerine OVERDUE olarak işaretlenmelidir. |
| **TC-INV-035** | Kısmi ödeme alındığında PARTIALLY_PAID geçişi | Sistem Entegrasyonu | 1000 TL SENT fatura | 400 TL tahsilat işlenir | Fatura durumu PARTIALLY_PAID, kalan bakiye 600 TL olmalıdır. |
| **TC-INV-036** | Kalan bakiye kapandığında PAID durumuna geçiş | Sistem Entegrasyonu | 600 TL kalan borçlu fatura | 600 TL tahsilat işlenir | Fatura durumu otomatik PAID (Ödendi) olmalıdır. |
| **TC-INV-037** | Tekrarlayan fatura cron motoru çalıştırma testi | Sistem İşi (Job) | Vakti gelen tekrarlayan fatura | `php artisan recurring:check` | Şablondan yeni bir fatura oluşturulup DB'ye yazılmalıdır. |
| **TC-INV-038** | PDF render çıktısında görsel ve matematiksel uyum | Sistem Çıktısı | Çok kalemli, vergili fatura | DomPDF render servisi | PDF içeriğindeki tutarlar UI ve DB ile birebir uyuşmalıdır. |

##### Güvenlik, Sınır Değer & Hata Testleri (4 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-INV-039** | BVA: Fatura kalem adedinde 0 ve negatif değer | BVA | Fatura oluşturma | Miktar: 0 veya -5 girilir | API ve UI işlemi reddetmeli (Validasyon hatası). |
| **TC-INV-040** | BVA: İndirim yüzdesinde sınır değer (%0, %100, %105) | BVA | 100 TL fatura | İskonto: %100.01 girilir | Hata vermeli; %100 kabul edilmeli, toplam 0 olmalıdır. |
| **TC-INV-041** | Multi-Tenancy Güvenliği: Başka firmanın faturasını okuma | IDOR / Güvenlik | Şirket A oturumu açık | `GET /api/v1/invoices/{Şirket_B_Fatura_ID}` | HTTP 404 veya 403 erişim engeli dönmelidir. |
| **TC-INV-042** | XSS Önleme: Fatura notları alanında script sanitization | XSS Güvenlik | Fatura kayıt formu | Not: `<script>alert('xss')</script>` | Script tagleri escape edilmeli, ekranda çalışmamalıdır. |

---

#### 👤 KİŞİ 2: Müşteriler ve Teklifler Modülü (Customers & Estimates)

##### Birim Testleri (Unit Tests - 12 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-CUS-001** | Müşteri tam adı / ticari unvan formatlama | String Mantığı | Müşteri modeli | `name: "Ahmet Yılmaz"` | Görüntülenen isim doğru parse edilmelidir. |
| **TC-CUS-002** | Müşteri kümülatif açık hesap bakiye hesabı | Agregasyon Testi | Müşterinin 3 faturası var | 500 TL (Ödenmiş), 300 TL (Açık), 200 TL (Açık) | Müşteri toplam açık bakiyesi 500 TL hesaplanmalıdır. |
| **TC-CUS-003** | Fatura adresi ile teslimat adresi klonlama | Veri Kopyalama | Müşteri kayıt nesnesi | Fatura adresi dolu, "Aynı olsun" aktif | Teslimat adresine aynı veriler atanmalıdır. |
| **TC-CUS-004** | Teklif (Estimate) toplam ve vergi formül testi | Matematiksel Formül| Teklif kalemi nesneleri | 2 Kalem, %18 KDV, 50 TL indirim | Toplam tutar doğru formülle hesaplanmalıdır. |
| **TC-CUS-005** | Teklif geçerlilik tarihi (`expiry_date`) kontrolü | Mantıksal Kontrol | Teklif tarihi: Bugün | Son geçerlilik: Dün | Validasyon reddi vermelidir (Geçmiş tarih olamaz). |
| **TC-CUS-006** | Teklif seri numarası formatlayıcı (`EST-000001`) | Formatlama | Seri numarası motoru | Prefix: "EST", Sayı: 1 | Format tam olarak `EST-000001` olmalıdır. |
| **TC-CUS-007** | Müşteri e-posta RFC 5322 format kontrolü | Regex / ECP | Müşteri kayıt modeli | `ahmet.yilmaz@sirket.com.tr` | Geçerli e-posta onaylanmalıdır. |
| **TC-CUS-008** | Müşteri telefon numarası temizleme fonksiyonu | String Sanitization | Girdi: `+90 (555) 123-4567` | Telefon formatlayıcı çağrılır | Temiz veri: `+905551234567` olarak saklanmalıdır. |
| **TC-CUS-009** | Teklif durumunun ACCEPTED olarak işaretlenmesi | Durum Atama | Teklif modeli | `status = STATUS_ACCEPTED` | Durum ACCEPTED olmalı ve accepted_at tarihi dolmalıdır. |
| **TC-CUS-010** | Teklif durumunun REJECTED olarak işaretlenmesi | Durum Atama | Teklif modeli | `status = STATUS_REJECTED` | Durum REJECTED olarak güncellenmelidir. |
| **TC-CUS-011** | Müşteri istatistik metrikleri fonksiyonu | Agregasyon Testi | Müşteri modeli | Fatura ve ödeme geçmişi | Toplam faturalanan ve ödenen metrikleri doğru dönmeli. |
| **TC-CUS-012** | Müşteri özel alan (Custom Fields) key-value eşleşmesi | Veri Modeli | Müşteri ve özel alanlar | `Vergi Dairesi: Kadıköy` | Özel alan ilişkisi hatasız ilişkilendirilmelidir. |

##### API & Entegrasyon Testleri (10 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-CUS-013** | `POST /api/v1/customers` - Müşteri oluşturma | Entegrasyon | Yetkili kullanıcı | İsim, e-posta, adres payload | HTTP 200, `customers` tablosuna başarıyla eklenmeli. |
| **TC-CUS-014** | `POST /api/v1/customers` - Tekrarlanan e-posta engeli | Eşsizlik Kuralı | Sistemde kayıtlı e-posta | Aynı e-posta ile yeni kayıt | HTTP 422 ("The email has already been taken"). |
| **TC-CUS-015** | `GET /api/v1/customers` - Filtreleme ve arama | API Arama | Çoklu müşteri kaydı | `?search=Ahmet` | Yalnızca eşleşen müşteriler dönmelidir. |
| **TC-CUS-016** | `GET /api/v1/customers/{id}/stats` - Özet metrikler | API Raporlama | Müşteri ID | İlgili ID ile istek | HTTP 200, faturalanan, ödenen, bakiye JSON'ı dönmeli. |
| **TC-CUS-017** | `PUT /api/v1/customers/{id}` - Müşteri güncelleme | Veri Güncelleme | Kayıtlı müşteri ID | Adres ve telefon güncellemesi | HTTP 200, veritabanındaki veriler güncellenmelidir. |
| **TC-CUS-018** | `DELETE /api/v1/customers/{id}` - İlişkili müşteri silme| Bütünlük Kuralı | Aktif faturası olan müşteri | Müşteri silme isteği | Hata fırlatılmalı veya faturalar korunmalıdır. |
| **TC-CUS-019** | `POST /api/v1/estimates` - Yeni teklif oluşturma | Entegrasyon | Yetkili kullanıcı | Teklif detayları ve kalemler | HTTP 200, `estimates` tablosuna kayıt. |
| **TC-CUS-020** | `POST /api/v1/estimates/{id}/convert-to-invoice` | İş Akışı API | Onaylanmış teklif | Faturaya dönüştür isteği | HTTP 200, yeni fatura oluşmalı ve ID'si dönmelidir. |
| **TC-CUS-021** | `POST /api/v1/estimates/{id}/send` - Teklif postalama | Mail Entegrasyonu | Kayıtlı teklif | Gönder isteği | E-posta bildirim kuyruğuna eklenmelidir. |
| **TC-CUS-022** | `POST /api/v1/customer/login` - Müşteri portalı login | Auth / Sanctum | Müşteri portal kullanıcısı | Geçerli e-posta ve şifre | HTTP 200 ve Sanctum müşteri erişim token'ı dönmelidir. |

##### UI & Uçtan Uca (E2E) Testleri (10 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-CUS-023** | Müşteri formunda "Aynı adres" checkbox davranışı | UI Reaktivite | Müşteri ekleme ekranı | Checkbox işaretlenir | Teslimat adresi inputları kilitlenmeli/otomatik kopyalanmalı. |
| **TC-CUS-024** | Müşteri detay ekranında sekmeler arası geçiş | UI Navigasyon | Müşteri profili açık | "Faturalar", "Teklifler" sekmeleri | İlgili alt tablolar sayfa yenilenmeden yüklenmelidir. |
| **TC-CUS-025** | Teklif oluşturma sihirbazı arayüz akışı | E2E Akış | Teklif sayfası | Müşteri seçilir, ürün eklenir | Tutar dinamik hesaplanmalı ve form geçerli olmalıdır. |
| **TC-CUS-026** | Teklif önizleme modalı açılması | UI Modal | Teklif listesi ekranı | "Önizle" butonuna tıklanır | Modal içinde şablon PDF önizlemesi görüntülenmelidir. |
| **TC-CUS-027** | "Faturaya Dönüştür" butonunda onay modalı | UI Onay Mekanizması| Teklif detay ekranı | "Convert to Invoice" tıklanır | Kullanıcıya onay penceresi ("Emin misiniz?") çıkmalıdır. |
| **TC-CUS-028** | Müşteri arama alanında Debounce optimizasyonu | UI Performans | Müşteri listesi | Hızlıca "Test" yazılır | Her harfte değil, yazma bitince tek API isteği gitmelidir. |
| **TC-CUS-029** | Müşteri portalı: Yalnızca kendi kayıtlarını görme | E2E Portal Testi | Müşteri girişi yapılmış | Portal faturalar sekmesi | Başka müşterilerin faturaları asla listelenmemelidir. |
| **TC-CUS-030** | Müşteri portalı: Teklif kabul etme / reddetme | E2E Kullanıcı Kararı| Portalda açık teklif | "Kabul Et" butonuna basılır | Teklif durumu ekranda anında ACCEPTED olmalıdır. |
| **TC-CUS-031** | Silme işleminde tehlike uyarısı (Delete modal) | UI Güvenlik | Müşteri profil sayfası | "Müşteriyi Sil" tıklanır | Kırmızı renkli kritik uyarı modalı gösterilmelidir. |
| **TC-CUS-032** | Telefon ve vergi no alanlarında giriş maskesi | UI Maskeleme | Müşteri formu | Rakamlar tuşlanır | `(555) 000-0000` format maskesi otomatik uygulanmalıdır. |

##### Sistem & İş Mantığı (Lifecycle) Testleri (6 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-CUS-033** | Teklif Yaşam Döngüsü: DRAFT -> SENT -> ACCEPTED | STT | Taslak teklif | Sırayla gönderme ve onay | Durum geçişleri eksiksiz tamamlanmalıdır. |
| **TC-CUS-034** | Tekliften Faturaya Veri Bütünlüğü Aktarımı | Veri Bütünlüğü | 3 Kalemli, iskontolu teklif | Faturaya dönüştürme işlemi | Fatura kalemleri, vergi ve toplam teklifle kuruşu kuruşuna aynı olmalı. |
| **TC-CUS-035** | Dönüştürülen teklifin referans faturaya bağlanması | İlşkisel Bütünlük | Dönüştürülen teklif | DB kontrolü | `estimates.invoice_id` yeni faturanın ID'si olmalıdır. |
| **TC-CUS-036** | Geçerlilik tarihi dolan teklifin EXPIRED olması | Zaman / Durum | Son tarihi dün olan teklif | Sistem zamanı kontrolü | Teklif durumu otomatik EXPIRED olmalıdır. |
| **TC-CUS-037** | Müşteri silindiğinde geçmiş faturaların korunması | İlişkisel Bütünlük | Faturalı müşteri silinir | Soft delete işlemi | Fatura tablosunda müşteri ID yetim kalmamalı, veriler korunmalıdır. |
| **TC-CUS-038** | Portaldan onaylanan teklifin yöneticiye bildirimi | Bildirim Akışı | Müşteri teklifi onaylar | Portal onayı | Yönetici dashboard'unda okunmamış bildirim oluşmalıdır. |

##### Güvenlik, Sınır Değer & Hata Testleri (4 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-CUS-039** | ECP: Geçersiz e-posta formatları testi | ECP | Müşteri formu | `ali@`, `ali@com`, `ali@@domain` | Geçersiz sınıflar için validasyon hatası verilmelidir. |
| **TC-CUS-040** | Yetki Güvenliği: Müşteri rolünün admin API'a erişimi | Yetkilendirme | Müşteri portal token'ı | `GET /api/v1/users` isteği | HTTP 403 Forbidden ile engellenmelidir. |
| **TC-CUS-041** | Multi-Tenancy Güvenliği: Şirketler arası müşteri izolasyonu| IDOR / Güvenlik | Şirket A oturumu açık | `PUT /api/v1/customers/{Şirket_B_ID}` | Güncelleme engellenmeli, 404/403 dönmelidir. |
| **TC-CUS-042** | SQL Enjeksiyonu: Müşteri arama inputu güvenliği | SQLi Güvenlik | Arama inputu | `admin' OR '1'='1` | Parametreli sorgu çalışmalı, tüm veriler sızmamalıdır. |

---

#### 👤 KİŞİ 3: Ödemeler, Giderler, Finansal Ayarlar ve Güvenlik (Payments, Expenses, Settings & RBAC)

##### Birim Testleri (Unit Tests - 12 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-PAY-001** | Kısmi ödeme sonrası kalan borç (`due_amount`) hesabı | Matematiksel Formül| Fatura: 1500 TL | Ödeme: 600 TL | Fatura kalan tutarı tam 900 TL (90000 cents) olmalıdır. |
| **TC-PAY-002** | Fazla ödeme (Overpayment) engelleme mantığı | Mantık Kuralı | Fatura borcu: 500 TL | Girilen ödeme: 501 TL | Validasyon kuralı başarısız olmalıdır (`amount <= due_amount`). |
| **TC-PAY-003** | Çoklu para birimi çapraz kur dönüştürücü formülü | Kur Dönüşümü | Ödeme: 100 EUR, Kur: 1.08 USD | Çevrim fonksiyonu | Hedef karşılık 108.00 USD hesaplanmalıdır. |
| **TC-PAY-004** | Gider (Expense) vergi dahil/hariç net tutar hesabı | Matematiksel Formül| Gider brüt: 118 TL | Vergi oranı: %18 dahil | Net gider: 100 TL, Vergi: 18 TL ayrıştırılmalıdır. |
| **TC-PAY-005** | Kategori bazlı toplam gider agregasyon fonksiyonu | Agregasyon Testi | "Ofis" kategorisinde 3 gider | 100 TL, 250 TL, 150 TL | Kategori toplamı 500 TL hesaplanmalıdır. |
| **TC-PAY-006** | Ödeme seri numarası (`PAY-000001`) otomatik artışı | Seri No Mantığı | Son ödeme: `PAY-000045` | Yeni ödeme kaydı | Yeni numara `PAY-000046` üretilmelidir. |
| **TC-PAY-007** | Ödeme yöntemi geçerlilik kontrolü | ECP | Sistem ödeme tipleri | Geçerli: "Bank Transfer", Geçersiz: "Fake"| Geçersiz yöntem reddedilmelidir. |
| **TC-PAY-008** | Para birimi basamak (Precision) formatlayıcı | Formatlama | JPY (0 basamak), USD (2 basamak)| Tutar: 100.50 | JPY için 101/100 yuvarlanmalı, USD için $100.50 olmalıdır. |
| **TC-PAY-009** | Vergi kimlik numarası (VKN/TCKN) format kontrolü | Algoritma Testi | Şirket ayarları modeli | 10 haneli VKN / 11 haneli TCKN | Format kurallarına uymayan değer hata vermelidir. |
| **TC-PAY-010** | Gider makbuzu dosya uzantısı (MIME type) filtresi | Whitelist Kontrol | Dosya yükleme kuralı | Yüklenen: `receipt.pdf` vs `script.exe` | Sadece image/* ve application/pdf onaylanmalıdır. |
| **TC-PAY-011** | Bouncer / RBAC yetki kontrol fonksiyonu | Yetki Matrisi | User yetkileri | "Accountant" kullanıcısı fatura silebilir mi? | Yetki matrisinde tanımlı değilse `false` dönmelidir. |
| **TC-PAY-012** | Net Kar/Zarar (Gelir - Gider) hesaplama algoritması | Agregasyon Formülü | Toplam tahsilat: 10.000 TL, Gider: 4.000 TL| Raporlama fonksiyonu | Net kar 6.000 TL hesaplanmalıdır. |

##### API & Entegrasyon Testleri (10 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-PAY-013** | `POST /api/v1/payments` - Tam ödeme kaydı | Entegrasyon | 1000 TL borçlu fatura | 1000 TL ödeme payload'ı | HTTP 200, fatura durumu PAID olmalıdır. |
| **TC-PAY-014** | `POST /api/v1/payments` - Kısmi ödeme kaydı | Entegrasyon | 1000 TL borçlu fatura | 400 TL ödeme payload'ı | HTTP 200, fatura durumu PARTIALLY_PAID olmalıdır. |
| **TC-PAY-015** | `POST /api/v1/payments` - Kalan borçtan fazla ödeme | Sınır / Validasyon | 500 TL borçlu fatura | 700 TL ödeme payload'ı | HTTP 422 Unprocessable Entity hatası dönmelidir. |
| **TC-PAY-016** | `GET /api/v1/payments` - Ödeme listesi ve filtreleme | API Filtreleme | Çeşitli ödemeler | `?payment_method_id=1` | Yalnızca seçili yöntemle yapılan ödemeler dönmelidir. |
| **TC-PAY-017** | `DELETE /api/v1/payments/{id}` - Ödeme iptali ve iade | Veri Geri Alma | Ödenmiş fatura | Ödeme silme isteği | Faturanın `due_amount` tutarı eski haline dönmelidir. |
| **TC-PAY-018** | `POST /api/v1/expenses` - Gider ve dosya yükleme | Multipart API | Yetkili kullanıcı | Gider alanları + makbuz görseli | HTTP 200, gider ve medya tablosuna kayıt. |
| **TC-PAY-019** | `GET /api/v1/expenses` - Tarih aralıklı gider listesi | API Raporlama | Gider kayıtları | `?from_date=2026-01-01&to_date=2026-06-01` | Sadece ilgili tarih aralığındaki giderler gelmelidir. |
| **TC-PAY-020** | `POST /api/v1/company/settings` - Ayar güncelleme | API Güncelleme | Şirket yöneticisi | Para birimi, tarih formatı payload | HTTP 200, `company_settings` tablosuna güncel veri. |
| **TC-PAY-021** | `POST /api/v1/tax-types` - Yeni vergi türü tanımlama | Entegrasyon | Yetkili kullanıcı | Vergi adı: "ÖTV", Oran: %20 | HTTP 200, `tax_types` tablosuna yeni vergi eklenmeli. |
| **TC-PAY-022** | `POST /api/v1/payment-methods` - Yeni ödeme yöntemi | Entegrasyon | Yetkili kullanıcı | "Stripe Online", Aktif: true | HTTP 200, ödeme yöntemleri listesine eklenmelidir. |

##### UI & Uçtan Uca (E2E) Testleri (10 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-PAY-023** | Faturadan "Ödeme Ekle" modalı açılması ve otomatik bakiye | UI Entegrasyon | Fatura detay sayfası | "Record Payment" butonuna tıklanır | Modal açılmalı ve tutar inputuna tam kalan borç gelmelidir. |
| **TC-PAY-024** | Ödeme modalında aşırı tutar girildiğinde inline hata | UI Validasyon | Ödeme modalı açık | Kalan borçtan büyük tutar yazılır | Form altında anlık kırmızı hata uyarısı belirmelidir. |
| **TC-PAY-025** | Ödeme yöntemi seçimi ve tarih seçici (Flatpickr) | UI Bileşen Testi | Ödeme formu | Tarih takvimden seçilir, yöntem seçilir | Seçilen tarih ve yöntem forma doğru aktarılmalıdır. |
| **TC-PAY-026** | Gider formu makbuz yükleme (Drag & Drop) arayüzü | Dosya Yükleme UI | Gider ekleme ekranı | Fiş görseli sürüklenip bırakılır | Önizleme resmi görünmeli ve dosya adı yazmalıdır. |
| **TC-PAY-027** | Dashboard özet kartlarının doğruluğu | E2E Dashboard | Dashboard ana sayfa | Toplam Satış, Gider, Alacak kartları | Hesaplanan kümülatif tutarlar ekranda doğru gösterilmelidir. |
| **TC-PAY-028** | Dashboard grafiğinin (Chart.js) tarih filtresi ile çizimi| UI Grafik Testi | Dashboard | Zaman filtresi: "This Year" seçilir | Grafik anında yeni verilerle yeniden çizilmelidir. |
| **TC-PAY-029** | Para birimi simgesi ve ayar değişikliği önizlemesi | UI Ayarlar | Şirket ayarları sayfası | Para birimi: TRY (₺) seçilir | Önizleme alanında tutarlar ₺ formatında güncellenmelidir. |
| **TC-PAY-030** | Kullanıcı yönetimi ekranında rol atama formu | UI Yetki Yönetimi| Kullanıcılar ekranı | Yeni kullanıcıya "Accountant" rolü atanır | Kullanıcı rol etiketi Accountant olarak güncellenmelidir. |
| **TC-PAY-031** | Ödeme makbuzu (Receipt) PDF buton etkileşimi | Dosya İndirme | Ödeme detay sayfası | "Download Receipt" tıklanır | Makbuz PDF çıktısı indirilmelidir. |
| **TC-PAY-032** | Giderler tablosunda kategoriye göre anlık filtreleme | Tablo Filtreleme | Gider listesi sayfası | Kategori dropdown'ından "Yemek" seçilir | Yalnızca yemek giderleri anlık listelenmelidir. |

##### Sistem & İş Mantığı (Lifecycle) Testleri (6 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-PAY-033** | İki Aşamalı Kısmi Tahsilat Kapatma Döngüsü | İş Akışı Döngüsü | 1000 TL fatura | 1. Gün: 300 TL ödeme, 2. Gün: 700 TL ödeme | Durum önce PARTIALLY_PAID, sonra tam PAID olmalıdır. |
| **TC-PAY-034** | Birden Fazla Faturanın Ayrı Ödemelerle Dengelenmesi | Finansal Akış | Müşterinin iki faturası (500 TL & 1000 TL)| Ayrı ayrı tahsilat işlenir | Müşterinin toplam borcu tam sıfırlanmalıdır. |
| **TC-PAY-035** | Hatalı ödeme silindiğinde faturanın tekrar borçlanması | Geri Alma (Rollback)| PAID durumunda fatura | Tek ödemesi silinir | Fatura tekrar UNPAID olmalı, kalan bakiye 1000 TL olmalıdır. |
| **TC-PAY-036** | Eklenen giderin Dashboard kar/zarar hesabına yansıması | Entegre Sistem Akışı| 5000 TL gelir olan sistem | 2000 TL yeni gider eklenir | Dashboard net gelir göstergesi anında 3000 TL'ye düşmelidir. |
| **TC-PAY-037** | Çapraz kurlu ödemede kur farkı kar/zarar doğrulaması | Finansal Dönüşüm | 100 USD fatura | 1.10 kurdan EUR ödeme | Şirket ana para birimi defteriyle tutarlar mutabık olmalıdır. |
| **TC-PAY-038** | Ödeme kaydedildiğinde müşteriye makbuz postalama | Arka Plan İşi (Job) | Bildirim ayarı aktif | Ödeme kaydedilir | `SendPaymentMail` kuyruk işi çalışmalı ve mail gönderilmelidir. |

##### Güvenlik, Sınır Değer & Hata Testleri (4 Adet)
| Test ID | Gereksinim / Test Tanımı | Test Tekniği | Ön Koşul | Girdi / Test Adımları | Beklenen Çıktı |
|---|---|---|---|---|---|
| **TC-PAY-039** | BVA: Ödeme tutarı için 0.00 TL ve negatif değer analizi | BVA | Ödeme kaydı | Tutar: `0.00` veya `-50.00` girilir | Validasyon kuralı `min:0.01` hatası vermelidir. |
| **TC-PAY-040** | RBAC: Muhasebeci rolünün şirket ayarlarını değiştirmesi engeli | Yetki Matrisi | "Accountant" rolü oturumu | `POST /api/v1/company/settings` isteği | HTTP 403 Forbidden ile reddedilmelidir. |
| **TC-PAY-041** | Zararlı dosya yükleme engeli (Malicious File Upload) | Dosya Güvenliği | Gider makbuzu alanı | `shell.php` veya `trojan.exe` yüklenir | MIME ve uzantı kontrolü dosyayı engellemeli (HTTP 422). |
| **TC-PAY-042** | Multi-Tenancy Güvenliği: Başka firmanın finansal raporuna erişim| IDOR / Güvenlik | Şirket A kullanıcısı | `GET /api/v1/reports/expenses?company_id=B` | Sistem yalnızca kullanıcının şirket verilerini dönmelidir. |

---

### 5. Test Uygulama Rehberi ve Teknoloji Önerileri

Projenin tesliminde hocanıza sunabileceğiniz test otomasyon kütüphaneleri:

1. **Backend Testleri (Unit & API Entegrasyon):**
   - Crater projesinde halihazırda kurulu olan **Pest PHP** veya **PHPUnit** kullanılmalıdır.
   - Komut: `php artisan test` veya `./vendor/bin/pest`
2. **Frontend Testleri (UI & Unit):**
   - Vue 3 ve Pinia bileşen testleri için **Vitest** ve `@vue/test-utils` tavsiye edilir.
3. **Uçtan Uca (E2E) Testleri:**
   - Modern tarayıcı otomasyonu için **Cypress** veya **Playwright**.
4. **API Doğrulama & Manuel/Koleksiyon Testleri:**
   - **Postman** (Test koleksiyonu ve Newman ile CI/CD otomasyonu).

---

### 6. Örnek Çalışır Test Kodları (Referans Şablonlar)

#### Örnek 1: Backend Pest PHP Entegrasyon Testi (`tests/Feature/Admin/InvoiceCalculationTest.php`)
```php
<?php

use Crater\Models\Invoice;
use Crater\Models\InvoiceItem;
use Crater\Models\Tax;
use Crater\Models\User;
use Laravel\Sanctum\Sanctum;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user, ['*']);
    $this->withHeaders(['company' => $user->companies()->first()->id ?? 1]);
});

test('TC-INV-013: yeni fatura basariyla olusturulur ve genel toplam dogrulanir', function () {
    $payload = [
        'customer_id' => 1,
        'invoice_date' => now()->format('Y-m-d'),
        'due_date' => now()->addDays(15)->format('Y-m-d'),
        'invoice_number' => 'INV-TEST-001',
        'discount_type' => 'percentage',
        'discount_val' => 10, // %10 indirim
        'items' => [
            [
                'name' => 'Yazılım Kalite Danışmanlığı',
                'quantity' => 2,
                'price' => 500, // Toplam 1000 TL
            ]
        ]
    ];

    $response = postJson('/api/v1/invoices', $payload);

    $response->assertStatus(200);
    $this->assertDatabaseHas('invoices', [
        'invoice_number' => 'INV-TEST-001',
        'sub_total' => 100000, // 1000.00 TL (cents)
        'total' => 90000,      // %10 indirimle 900.00 TL (cents)
    ]);
});
```

#### Örnek 2: Frontend Vue Test Utils / Vitest Bileşen Testi (`RecordPaymentModal.spec.js`)
```javascript
import { mount } from '@vue/test-utils'
import { describe, it, expect } from 'vitest'
import RecordPaymentModal from '@/admin/views/payments/RecordPaymentModal.vue'

describe('TC-PAY-024: Fazla Ödeme Girişinde Hata Uyarısı', () => {
  it('girilen tutar kalan bakiyeden buyukse submit butonu engellenmeli ve hata gostermelidir', async () => {
    const wrapper = mount(RecordPaymentModal, {
      props: {
        dueAmount: 500, // Kalan borç 500 TL
      }
    })

    const input = wrapper.find('input[name="amount"]')
    await input.setValue('600') // 600 TL girilir (Kural ihlali)

    expect(wrapper.text()).toContain('Tutar kalan borçtan fazla olamaz')
    const submitBtn = wrapper.find('button[type="submit"]')
    expect(submitBtn.attributes('disabled')).toBeDefined()
  })
})
```

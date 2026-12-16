import path from 'path';
import { test, expect } from '@playwright/test';
import {
  loginAsAdmin,
  seedScenario,
  queryDb,
  inputGroupByLabel,
  selectFromBaseMultiselect,
  fillMoneyInput,
} from '../helpers/crater';

const RECEIPT_PNG = path.resolve(__dirname, '../fixtures/receipt.png');

test.describe('KİŞİ 3 - UI & E2E Testleri (TC-PAY-023 .. TC-PAY-032)', () => {

  /**
   * TC-PAY-023: Faturadan "Ödeme Ekle" modalı açılması ve otomatik bakiye
   * Ön Koşul: Fatura detay sayfası (SENT fatura, borç: 1000.00)
   * Adımlar: "Record Payment" butonuna tıklanır
   * Beklenen: Modal açılmalı ve tutar inputuna tam kalan borç gelmelidir.
   */
  test('TC-PAY-023: Faturadan "Record Payment" tıklandığında ödeme modalı açılmalı ve kalan bakiye otomatik dolmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-023');

    await test.step('Admin olarak giriş yap ve fatura detay sayfasına git', async () => {
      await loginAsAdmin(page);
      await page.goto(`/admin/invoices/${data.invoice_id}/view`);
      await page.waitForLoadState('networkidle');
    });

    await test.step('"Record Payment" butonuna tıkla', async () => {
      const recordPaymentBtn = page.getByRole('button', { name: /Record Payment/i });
      await expect(recordPaymentBtn).toBeVisible();
      await recordPaymentBtn.click();
      await page.waitForLoadState('networkidle');
    });

    await test.step('Kalan borcun (1,000.00) otomatik dolduğunu doğrula', async () => {
      const amountInput = inputGroupByLabel(page, 'Amount').locator('input').first();
      await expect(amountInput).toBeVisible();
      await expect(amountInput).toHaveValue(/1,000\.00/);
    });

    await test.step('Gereksinim kontrolü: Sayfa geçişi yerine Modal açılmış olmalıdır', async () => {
      // Honest verification: Requirement states a Modal must open on Invoice detail page.
      // Crater instead navigates away to /admin/payments/{id}/create without opening a modal.
      const modalVisible = await page.locator('[role="dialog"], .v-modal, .sw-modal').isVisible().catch(() => false);
      expect(
        modalVisible,
        `Gereksinim fatura detay sayfasında modal açılmasını bekliyor; ancak Crater modal açmak yerine tam sayfa yönlendirmesi yaptı (${page.url()}). Kalan borç ($ 1,000.00) otomatik dolmuştur.`
      ).toBe(true);
    });
  });

  /**
   * TC-PAY-024: Ödeme formunda aşırı tutar girildiğinde inline hata
   * Ön Koşul: Ödeme formu açık (kalan borç: 1000.00)
   * Adımlar: Kalan borçtan büyük tutar (1500.00) yazılır
   * Beklenen: Form altında anlık kırmızı hata uyarısı belirmelidir.
   */
  test('TC-PAY-024: Ödeme formunda kalan borçtan büyük tutar girildiğinde anlık kırmızı inline hata gösterilmelidir', async ({ page }) => {
    const data = seedScenario('tc-pay-024');

    await test.step('Admin girişi yap ve fatura ödeme ekranını aç', async () => {
      await loginAsAdmin(page);
      await page.goto(`/admin/payments/${data.invoice_id}/create`);
      await page.waitForLoadState('networkidle');
    });

    await test.step('Kalan borçtan (1000.00) büyük tutar (1500.00) gir', async () => {
      const amountGroup = inputGroupByLabel(page, 'Amount');
      const amountInput = amountGroup.locator('input').first();
      await expect(amountInput).toHaveValue(/1,000\.00/);
      await fillMoneyInput(amountInput, '150000');
    });

    await test.step('Anlık kırmızı Vuelidate inline hata mesajını doğrula', async () => {
      const amountGroup = inputGroupByLabel(page, 'Amount');
      const errorText = amountGroup.locator('span.block.text-red-500');
      await expect(errorText).toBeVisible();
      await expect(errorText).toContainText(/due amount|less than|greater/i);
    });
  });

  /**
   * TC-PAY-025: Ödeme yöntemi seçimi ve tarih seçici (Flatpickr)
   * Ön Koşul: Ödeme formu
   * Adımlar: Tarih takvimden (Flatpickr) seçilir, ödeme yöntemi (Bank Transfer) seçilir
   * Beklenen: Seçilen tarih ve yöntem forma doğru aktarılmalıdır.
   */
  test('TC-PAY-025: Flatpickr tarih seçici ve ödeme yöntemi dropdown değerleri forma doğru aktarılmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-025');

    await test.step('Ödeme oluşturma sayfasını aç', async () => {
      await loginAsAdmin(page);
      await page.goto(`/admin/payments/${data.invoice_id}/create`);
      await page.waitForLoadState('networkidle');
      await expect(inputGroupByLabel(page, 'Amount').locator('input').first()).toHaveValue(/1,000\.00/);
    });

    await test.step('Flatpickr takvimini aç ve ayın 15. gününü seç', async () => {
      const dateGroup = inputGroupByLabel(page, 'Date');
      const visibleDateInput = dateGroup.locator('input:not([type="hidden"])').first();
      await visibleDateInput.click();
      const calendar = page.locator('.flatpickr-calendar.open');
      await expect(calendar).toBeVisible();
      await calendar.locator('.flatpickr-day:not(.prevMonthDay):not(.nextMonthDay)', { hasText: /^15$/ }).first().click();
      await expect(visibleDateInput).toHaveValue(/15/);
    });

    await test.step('Ödeme yöntemi dropdown üzerinden "Bank Transfer" seç', async () => {
      const modeGroup = inputGroupByLabel(page, 'Payment Mode');
      await selectFromBaseMultiselect(modeGroup, 'Bank Transfer');
      await expect(modeGroup).toContainText('Bank Transfer');
    });

    await test.step('Ödemeyi kaydet ve veritabanında seçilen tutar ve ödeme yöntemini doğrula', async () => {
      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
      const latest = queryDb('latest_payment');
      expect(Number(latest.amount)).toBe(100000);
    });
  });

  /**
   * TC-PAY-026: Gider formu makbuz yükleme (Drag & Drop) arayüzü
   * Ön Koşul: Gider ekleme ekranı
   * Adımlar: Fiş görseli sürüklenip bırakılır / yüklenir
   * Beklenen: Önizleme resmi görünmeli ve dosya adı yazmalıdır.
   */
  test('TC-PAY-026: Gider formunda makbuz görseli yüklendiğinde hem önizleme resmi hem dosya adı görünmelidir', async ({ page }) => {
    seedScenario('tc-pay-026');

    await test.step('Gider ekleme sayfasını aç', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/expenses/create');
      await page.waitForLoadState('networkidle');
    });

    await test.step('Drag & Drop yükleme alanının görünür olduğunu doğrula ve makbuz görseli (receipt.png) yükle', async () => {
      await expect(page.getByText(/Drag a file here/i)).toBeVisible();
      const fileInput = page.locator('#file-upload');
      await fileInput.setInputFiles(RECEIPT_PNG);
    });

    await test.step('Önizleme resminin (<img>) göründüğünü doğrula', async () => {
      const previewImg = page.locator('form.avatar-upload img[src^="data:image"]');
      await expect(previewImg).toBeVisible();
    });

    await test.step('Gereksinim kontrolü: Yüklenen dosya adının ("receipt.png") arayüzde yazması gerekir', async () => {
      // Honest verification: BaseFileUploader.vue renders file name ONLY in the v-else branch (non-image files),
      // so for image files the thumbnail appears but the filename is omitted from the DOM.
      const uploaderText = await page.locator('form.avatar-upload').innerText();
      expect(
        uploaderText,
        'BaseFileUploader.vue resim dosyalarında önizleme <img> gösteriyor ancak dosya adını (receipt.png) yalnızca v-else (resim dışı dosya) bloğunda render ettiği için dosya adı ekranda yazmıyor.'
      ).toContain('receipt.png');
    });
  });

  /**
   * TC-PAY-027: Dashboard özet kartlarının doğruluğu
   * Ön Koşul: Dashboard ana sayfa (Seed: Sales 5000, Receipts 3000, Expenses 1000, Due 2000, Net Income 2000)
   * Beklenen: Hesaplanan kümülatif tutarlar ekranda doğru gösterilmelidir.
   */
  test('TC-PAY-027: Dashboard özet kartları (Amount Due, Sales, Receipts, Expenses, Net Income) doğru kümülatif tutarları göstermelidir', async ({ page }) => {
    seedScenario('tc-pay-027');

    await test.step('Dashboard sayfasını yükle', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/dashboard');
      await page.waitForLoadState('networkidle');
    });

    await test.step('Alacak (Amount Due), Satış (Sales), Tahsilat (Receipts), Gider (Expenses) ve Net Gelir kartlarını doğrula', async () => {
      const bodyText = await page.locator('main, #app').first().innerText();
      expect(bodyText).toContain('Amount Due');
      expect(bodyText).toContain('2,000.00'); // Amount Due & Net Income
      expect(bodyText).toContain('5,000.00'); // Sales
      expect(bodyText).toContain('3,000.00'); // Receipts
      expect(bodyText).toContain('1,000.00'); // Expenses
    });
  });

  /**
   * TC-PAY-028: Dashboard grafiğinin (Chart.js) tarih filtresi ile çizimi
   * Ön Koşul: Dashboard
   * Adımlar: Zaman filtresi değiştirilir ("Previous year" -> "This year")
   * Beklenen: Grafik anında yeni verilerle yeniden çizilmelidir.
   */
  test('TC-PAY-028: Dashboard Chart.js grafiği zaman filtresi ("Previous year" / "This year") değiştiğinde yeni verilerle güncellenmelidir', async ({ page }) => {
    seedScenario('tc-pay-028');

    await test.step('Dashboard sayfasını aç ve Chart.js canvas öğesini doğrula', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/dashboard');
      await page.waitForLoadState('networkidle');
      const canvas = page.locator('canvas').first();
      await expect(canvas).toBeVisible();
      const box = await canvas.boundingBox();
      expect(box && box.width > 100 && box.height > 100).toBeTruthy();
    });

    await test.step('Zaman filtresini "Previous year" yap ve grafik/verilerin güncellendiğini doğrula', async () => {
      const yearSelectBox = page.locator('main div[tabindex]', { hasText: /This year/i }).first();
      await yearSelectBox.click();
      const [prevResp] = await Promise.all([
        page.waitForResponse((r) => r.url().includes('/api/v1/dashboard') && r.url().includes('previous_year=true') && r.status() === 200),
        yearSelectBox.locator('ul li', { hasText: 'Previous year' }).first().click(),
      ]);
      const prevJson = await prevResp.json();
      expect(Number(prevJson.total_sales)).toBe(250000);
      expect(Number(prevJson.total_expenses)).toBe(50000);
      await expect(page.locator('main')).toContainText('2,500.00');
      await expect(page.locator('main')).toContainText('500.00');
    });

    await test.step('Zaman filtresini tekrar "This year" seç ve güncel yıl verilerini doğrula', async () => {
      const yearSelectBox = page.locator('main div[tabindex]', { hasText: /Previous year/i }).first();
      await yearSelectBox.click();
      const [currResp] = await Promise.all([
        page.waitForResponse((r) => r.url().includes('/api/v1/dashboard') && !r.url().includes('previous_year') && r.status() === 200),
        yearSelectBox.locator('ul li', { hasText: 'This year' }).first().click(),
      ]);
      const currJson = await currResp.json();
      expect(Number(currJson.total_sales)).toBe(500000);
      await expect(page.locator('main')).toContainText('5,000.00');
    });
  });

  /**
   * TC-PAY-029: Para birimi simgesi ve ayar değişikliği önizlemesi
   * Ön Koşul: Şirket ayarları sayfası (Preferences)
   * Adımlar: Para birimi: TRY (₺) seçilir
   * Beklenen: Önizleme alanında tutarlar ₺ formatında güncellenmelidir.
   */
  test('TC-PAY-029: Şirket tercihleri sayfasında para birimi TRY (₺) seçilebilmeli ve önizleme alanında ₺ formatı gösterilmelidir', async ({ page }) => {
    seedScenario('tc-pay-029');

    await test.step('Ayarlar -> Tercihler (Preferences) sayfasına git', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/settings/preferences');
      await page.waitForLoadState('networkidle');
    });

    await test.step('Para birimi seçicisinin etkileşime açık olduğunu ve TRY (₺) önizlemesi sunduğunu doğrula', async () => {
      const currencyGroup = inputGroupByLabel(page, 'Currency');
      const currencySelectBox = currencyGroup.locator('div[tabindex]').first();
      await expect(currencySelectBox).toBeVisible();

      const isDisabled = await currencySelectBox.evaluate((el) => {
        const cls = el.className || '';
        return (
          el.getAttribute('tabindex') === '-1' ||
          cls.includes('cursor-default') ||
          cls.includes('bg-gray-200') ||
          el.hasAttribute('disabled')
        );
      });

      expect(
        isDisabled,
        'PreferencesSetting.vue:24 üzerinde Currency BaseMultiselect bileşeni hardcoded `disabled` olarak kilitlenmiştir (tabindex="-1", bg-gray-200 cursor-default); sıfır işlemli yeni şirkette bile kullanıcı arayüzden TRY seçememekte ve sayfada para birimi önizleme alanı bulunmamaktadır.'
      ).toBe(false);
    });
  });

  /**
   * TC-PAY-030: Kullanıcı yönetimi ekranında rol atama formu
   * Ön Koşul: Kullanıcılar ekranı (Accountant rolü sistemde tanımlı)
   * Adımlar: Yeni kullanıcıya "Accountant" rolü atanır
   * Beklenen: Kullanıcı rol etiketi Accountant olarak güncellenmelidir.
   */
  test('TC-PAY-030: Kullanıcı yönetimi ekranında yeni kullanıcıya Accountant rolü atanabilmeli ve listede rol etiketi görünmelidir', async ({ page }) => {
    seedScenario('tc-pay-030');

    await test.step('Kullanıcı oluşturma ekranına git ve Accountant rolü ile yeni kullanıcı oluştur', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/users/create');
      await page.waitForLoadState('networkidle');

      // Name & Email
      await inputGroupByLabel(page, 'Name').locator('input').first().fill('Ayse Muhasebe');
      await inputGroupByLabel(page, 'Email').locator('input').first().fill('ayse.accountant@crater.test');

      // Companies BaseMultiselect (tags mode)
      const companiesGroup = inputGroupByLabel(page, 'Companies');
      await selectFromBaseMultiselect(companiesGroup);

      // Dynamic Role BaseMultiselect for selected company
      const roleGroup = inputGroupByLabel(page, 'Role');
      await expect(roleGroup).toBeVisible();
      await selectFromBaseMultiselect(roleGroup, 'Accountant');

      // Password
      await page.locator('input[name="new-password"]').fill('SecretPass123!');

      await Promise.all([
        page.waitForURL('**/admin/users', { timeout: 20000 }),
        page.getByRole('button', { name: /Save User/i }).click(),
      ]);
      await page.waitForLoadState('networkidle');
    });

    await test.step('Veritabanında rol atamasının başarılı olduğunu doğrula', async () => {
      const dbUser = queryDb('latest_user', 'ayse.accountant@crater.test');
      expect(dbUser).not.toBeNull();
      expect(dbUser.roles).toContain('Accountant');
    });

    await test.step('Gereksinim kontrolü: Kullanıcılar listesinde "Accountant" rol etiketi görünmelidir', async () => {
      // Wait for BaseTable async fetch to finish rendering rows
      await expect(page.locator('table tbody')).toContainText('Ayse Muhasebe', { timeout: 15000 });
      // Honest verification: Users/Index.vue table only shows Name, Email, Phone, Added On, Actions — NO Role column/badge!
      const tableText = await page.locator('table').innerText();
      expect(tableText).toContain('Ayse Muhasebe');
      expect(
        tableText,
        'Kullanıcıya Accountant rolü DB seviyesinde atanmıştır ancak resources/scripts/admin/views/users/Index.vue tablosunda Role sütunu veya rol etiketi bulunmadığından ekranda "Accountant" etiketi görünmemektedir.'
      ).toContain('Accountant');
    });
  });

  /**
   * TC-PAY-031: Ödeme makbuzu (Receipt) PDF buton etkileşimi
   * Ön Koşul: Ödeme detay sayfası
   * Adımlar: "Download Receipt" tıklanır
   * Beklenen: Makbuz PDF çıktısı indirilmelidir.
   */
  test('TC-PAY-031: Ödeme detay sayfasında "Download Receipt" butonu tıklanarak makbuz PDF indirilmelidir', async ({ page }) => {
    const data = seedScenario('tc-pay-031');

    await test.step('Ödeme detay sayfasını aç ve PDF iframe önizlemesini doğrula', async () => {
      await loginAsAdmin(page);
      await page.goto(`/admin/payments/${data.payment_id}/view`);
      await page.waitForLoadState('networkidle');
      await expect(page.locator('iframe[src*="/payments/pdf/"]')).toBeVisible();
    });

    await test.step('Gereksinim kontrolü: "Download Receipt" butonunun varlığını kontrol et (header ve aksiyon menüsü)', async () => {
      const headerActions = page.getByRole('button', { name: /Send Payment Receipt/i }).locator('..');
      await headerActions.locator('button').last().click().catch(() => {});

      const downloadBtn = page.locator('a, button', { hasText: /Download Receipt|Download PDF/i });
      const count = await downloadBtn.count();

      expect(
        count,
        'Ödeme detay sayfasında (payments/View.vue ve PaymentIndexDropdown.vue) yalnızca "Send Payment Receipt" ve "Copy PDF Url" seçenekleri bulunmaktadır; "Download Receipt" indirme butonu UI\'da mevcut değildir (DownloadPaymentPdfController.php routes/web.php\'de kayıtlı değildir).'
      ).toBeGreaterThan(0);
    });
  });

  /**
   * TC-PAY-032: Giderler tablosunda kategoriye göre anlık filtreleme
   * Ön Koşul: Gider listesi sayfası ("Yemek" ve "Ulaşım" kategorilerinde giderler)
   * Adımlar: Kategori dropdown'ından "Yemek" seçilir
   * Beklenen: Yalnızca yemek giderleri anlık listelenmelidir.
   */
  test('TC-PAY-032: Giderler tablosunda "Yemek" kategorisi seçildiğinde yalnızca yemek giderleri anlık listelenmelidir', async ({ page }) => {
    seedScenario('tc-pay-032');

    await test.step('Gider listesi sayfasına git ve tüm kategorilerin yüklendiğini gör', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/expenses');
      await page.waitForLoadState('networkidle');
      const table = page.locator('table');
      await expect(table).toContainText('Yemek');
      await expect(table).toContainText('Ulaşım');
    });

    await test.step('Filter panelini aç ve kategori dropdown üzerinden "Yemek" seç', async () => {
      await page.getByRole('button', { name: /Filter/i }).click();
      const catGroup = inputGroupByLabel(page, 'Category');
      const waitFilter = page.waitForResponse(
        (r) => r.url().includes('/api/v1/expenses') && r.url().includes('expense_category_id=') && r.status() === 200
      );
      await selectFromBaseMultiselect(catGroup, 'Yemek');
      await waitFilter;
      await page.waitForTimeout(300);
    });

    await test.step('Tabloda yalnızca "Yemek" giderlerinin listelendiğini ve "Ulaşım" giderinin gizlendiğini doğrula', async () => {
      const tbodyText = await page.locator('table tbody').innerText();
      expect(tbodyText).toContain('Yemek');
      expect(tbodyText).not.toContain('Ulaşım');
    });
  });

});

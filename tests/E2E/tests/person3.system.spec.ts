import { test, expect } from '@playwright/test';
import {
  loginAsAdmin,
  seedScenario,
  queryDb,
  inputGroupByLabel,
  selectFromBaseMultiselect,
  fillMoneyInput,
} from '../helpers/crater';

test.describe('KİŞİ 3 - Sistem & İş Mantığı (Lifecycle) Testleri (TC-PAY-033 .. TC-PAY-038)', () => {

  /**
   * TC-PAY-033: İki Aşamalı Kısmi Tahsilat Kapatma Döngüsü
   * Ön Koşul: 1000.00 SENT fatura (UNPAID)
   * Adımlar: 1. Aşama: 300.00 ödeme, 2. Aşama: 700.00 ödeme
   * Beklenen: Durum önce PARTIALLY_PAID (kalan 700.00), sonra tam PAID (kalan 0.00) olmalıdır.
   */
  test('TC-PAY-033: İki aşamalı kısmi tahsilat döngüsü (300 + 700 = 1000) faturayı önce PARTIALLY_PAID sonra PAID yapmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-033');

    await test.step('Admin girişi yap ve faturanın başlangıçta UNPAID (1,000.00) olduğunu doğrula', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/invoices');
      await page.waitForLoadState('networkidle');
      const row = page.locator('table tbody tr', { hasText: data.invoice_number });
      await expect(row).toContainText('UNPAID');
      await expect(row).toContainText('1,000.00');
    });

    await test.step('1. Ödeme (Kısmi): Faturadan Record Payment ile 300.00 ödeme kaydet', async () => {
      await page.goto(`/admin/invoices/${data.invoice_id}/view`);
      await page.waitForLoadState('networkidle');
      await page.getByRole('button', { name: /Record Payment/i }).click();
      await page.waitForLoadState('networkidle');

      const amountInput = inputGroupByLabel(page, 'Amount').locator('input').first();
      await expect(amountInput).toHaveValue(/1,000\.00/);
      await fillMoneyInput(amountInput, '30000');

      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
    });

    await test.step('1. Ödeme sonrası faturanın PARTIALLY_PAID ve kalan borcun 700.00 olduğunu doğrula (UI + DB)', async () => {
      const invAfterFirst = queryDb('invoice', data.invoice_id);
      expect(invAfterFirst.paid_status).toBe('PARTIALLY_PAID');
      expect(Number(invAfterFirst.due_amount)).toBe(70000);

      await page.goto('/admin/invoices');
      await page.waitForLoadState('networkidle');
      const row = page.locator('table tbody tr', { hasText: data.invoice_number });
      await expect(row).toContainText(/PARTIALLY[_ ]PAID/i);
      await expect(row).toContainText('700.00');
    });

    await test.step('2. Ödeme (Kapanış): Faturadan Record Payment ile kalan 700.00 tutarı öde', async () => {
      await page.goto(`/admin/invoices/${data.invoice_id}/view`);
      await page.waitForLoadState('networkidle');
      await page.getByRole('button', { name: /Record Payment/i }).click();
      await page.waitForLoadState('networkidle');

      const amountInput = inputGroupByLabel(page, 'Amount').locator('input').first();
      await expect(amountInput).toHaveValue(/700\.00/);

      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
    });

    await test.step('2. Ödeme sonrası faturanın PAID (COMPLETED) ve kalan borcun 0.00 olduğunu doğrula (UI + DB)', async () => {
      const invAfterSecond = queryDb('invoice', data.invoice_id);
      expect(invAfterSecond.paid_status).toBe('PAID');
      expect(invAfterSecond.status).toBe('COMPLETED');
      expect(Number(invAfterSecond.due_amount)).toBe(0);

      await page.goto('/admin/invoices');
      await page.waitForLoadState('networkidle');
      const row = page.locator('table tbody tr', { hasText: data.invoice_number });
      await expect(row).toContainText(/PAID/i);
      await expect(row).toContainText('0.00');
    });
  });

  /**
   * TC-PAY-034: Birden Fazla Faturanın Ayrı Ödemelerle Dengelenmesi
   * Ön Koşul: Müşterinin iki faturası (500.00 & 1000.00 = 1500.00 toplam borç)
   * Adımlar: Ayrı ayrı tahsilat işlenir
   * Beklenen: Müşterinin toplam borcu tam sıfırlanmalıdır.
   */
  test('TC-PAY-034: Müşterinin 500 ve 1000 tutarlı iki faturası ayrı ödemelerle kapandığında toplam borç sıfırlanmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-034');

    await test.step('Müşteriler listesinde başlangıç borcunun 1,500.00 olduğunu doğrula', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/customers');
      await page.waitForLoadState('networkidle');
      const custRow = page.locator('table tbody tr', { hasText: data.customer_name });
      await expect(custRow).toContainText('1,500.00');
      expect(queryDb('customer_due', data.customer_id).due_amount).toBe(150000);
    });

    await test.step('1. Fatura (500.00) için tam ödeme kaydet', async () => {
      await page.goto(`/admin/payments/${data.invoice1_id}/create`);
      await page.waitForLoadState('networkidle');
      const amountInput = inputGroupByLabel(page, 'Amount').locator('input').first();
      await expect(amountInput).toHaveValue(/500\.00/);
      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
      expect(queryDb('customer_due', data.customer_id).due_amount).toBe(100000);
    });

    await test.step('2. Fatura (1,000.00) için tam ödeme kaydet', async () => {
      await page.goto(`/admin/payments/${data.invoice2_id}/create`);
      await page.waitForLoadState('networkidle');
      const amountInput = inputGroupByLabel(page, 'Amount').locator('input').first();
      await expect(amountInput).toHaveValue(/1,000\.00/);
      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
    });

    await test.step('Müşterinin toplam borcunun UI ve DB üzerinde tam 0.00 olduğunu doğrula', async () => {
      const due = queryDb('customer_due', data.customer_id);
      expect(due.due_amount).toBe(0);
      expect(due.base_due_amount).toBe(0);

      await page.goto('/admin/customers');
      await page.waitForLoadState('networkidle');
      const custRow = page.locator('table tbody tr', { hasText: data.customer_name });
      await expect(custRow).toContainText('0.00');
    });
  });

  /**
   * TC-PAY-035: Hatalı ödeme silindiğinde faturanın tekrar borçlanması (Rollback)
   * Ön Koşul: PAID durumunda 1000.00 fatura (tek ödemeli)
   * Adımlar: Tek ödemesi arayüzden silinir
   * Beklenen: Fatura tekrar UNPAID olmalı, kalan bakiye (due_amount ve Dashboard base_due_amount) 1000.00 olmalıdır.
   */
  test('TC-PAY-035: PAID faturanın ödemesi silindiğinde fatura UNPAID olmalı ve tüm sistem bakiyeleri (due_amount + Dashboard base_due_amount) 1,000.00 olarak geri yüklenmelidir', async ({ page }) => {
    const data = seedScenario('tc-pay-035');

    await test.step('Ödeme detay sayfasına git ve ödemeyi arayüzden sil (Rollback)', async () => {
      await loginAsAdmin(page);
      await page.goto(`/admin/payments/${data.payment_id}/view`);
      await page.waitForLoadState('networkidle');

      // Open the action dropdown next to "Send Payment Receipt"
      const headerActions = page.getByRole('button', { name: /Send Payment Receipt/i }).locator('..');
      await headerActions.locator('button').last().click();

      await page.getByRole('menuitem', { name: /Delete/i }).click();

      // Confirm deletion modal ("Are you sure?" -> "Ok")
      const okBtn = page.getByRole('button', { name: /^Ok$/i });
      await expect(okBtn).toBeVisible();
      await Promise.all([
        page.waitForResponse((r) => r.url().includes('/api/v1/payments/delete') && r.status() === 200),
        okBtn.click(),
      ]);
      await page.waitForURL('**/admin/payments', { timeout: 20000 });
    });

    await test.step('Fatura kaydının UNPAID durumuna döndüğünü ve due_amount=100000 olduğunu doğrula (UI + DB)', async () => {
      const inv = queryDb('invoice', data.invoice_id);
      expect(inv.paid_status).toBe('UNPAID');
      expect(Number(inv.due_amount)).toBe(100000);

      await page.goto('/admin/invoices');
      await page.waitForLoadState('networkidle');
      const row = page.locator('table tbody tr', { hasText: 'INV-000001' });
      await expect(row).toContainText('UNPAID');
      await expect(row).toContainText('1,000.00');
    });

    await test.step('Sistem bütünlüğü kontrolü: Dashboard Amount Due (base_due_amount) 1,000.00 olarak geri dönmelidir', async () => {
      // Genuine system-level rollback bug in Crater's Payment::deletePayments() (app/Models/Payment.php:248):
      // It restores `due_amount`, but FORGETS to recalculate `base_due_amount`, leaving Dashboard Amount Due stuck at $0.00!
      await page.goto('/admin/dashboard');
      await page.waitForLoadState('networkidle');

      const inv = queryDb('invoice', data.invoice_id);
      const totals = queryDb('dashboard_totals');

      expect(
        Number(inv.base_due_amount),
        `Rollback hatası (app/Models/Payment.php:248): Payment::deletePayments() faturanın due_amount alanını ${inv.due_amount} (1000.00) yaptı ancak base_due_amount alanını 0 bıraktı! Bu nedenle Dashboard Amount Due kartı $0.00 (total_amount_due=${totals.total_amount_due}) göstermektedir.`
      ).toBe(100000);
    });
  });

  /**
   * TC-PAY-036: Eklenen giderin Dashboard kar/zarar hesabına yansıması
   * Ön Koşul: 5000.00 gelir olan sistem (0 gider -> Net Gelir 5000.00)
   * Adımlar: Arayüzden 2000.00 yeni gider eklenir
   * Beklenen: Dashboard net gelir göstergesi anında 3000.00'e düşmelidir.
   */
  test('TC-PAY-036: 5,000 gelirli sisteme 2,000 yeni gider eklendiğinde Dashboard Net Income anında 3,000.00 olmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-036');

    await test.step('Dashboard başlangıç durumunu doğrula: Receipts=5,000.00, Expenses=0.00, Net Income=5,000.00', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/dashboard');
      await page.waitForLoadState('networkidle');

      const totalsBefore = queryDb('dashboard_totals');
      expect(totalsBefore.total_receipts).toBe(500000);
      expect(totalsBefore.total_expenses).toBe(0);
      await expect(page.locator('main')).toContainText('5,000.00');
    });

    await test.step('Gider ekleme ekranından 2,000.00 tutarında yeni gider oluştur', async () => {
      await page.goto('/admin/expenses/create');
      await page.waitForLoadState('networkidle');

      // Select Category
      const catGroup = inputGroupByLabel(page, 'Category');
      await selectFromBaseMultiselect(catGroup, data.category_name);

      // Enter Amount: 2000.00
      const amountInput = inputGroupByLabel(page, 'Amount').locator('input').first();
      await fillMoneyInput(amountInput, '200000');

      // Note
      await inputGroupByLabel(page, 'Note').locator('textarea').fill('Yillik yazilim lisans gideri');

      await Promise.all([
        page.waitForURL('**/admin/expenses', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Expense/i }).click(),
      ]);
    });

    await test.step('Dashboard sayfasına dön ve Expenses=2,000.00, Net Income=3,000.00 değerlerini doğrula', async () => {
      await page.goto('/admin/dashboard');
      await page.waitForLoadState('networkidle');

      const totalsAfter = queryDb('dashboard_totals');
      expect(totalsAfter.total_receipts).toBe(500000);
      expect(totalsAfter.total_expenses).toBe(200000);
      expect(totalsAfter.total_receipts - totalsAfter.total_expenses).toBe(300000);

      const appText = await page.locator('main').innerText();
      expect(appText).toContain('5,000.00'); // Sales & Receipts
      expect(appText).toContain('2,000.00'); // Expenses
      expect(appText).toContain('3,000.00'); // Net Income
    });
  });

  /**
   * TC-PAY-037: Çapraz kurlu ödemede kur farkı kar/zarar doğrulaması
   * Ön Koşul: Şirket ana para birimi USD, EUR müşterisinin 100.00 EUR faturası (Fatura kuru: 1.00 -> 100 USD)
   * Adımlar: 1.10 kurdan 100.00 EUR ödeme kaydedilir (Tahsilat karşılığı: 110 USD)
   * Beklenen: Şirket ana para birimi defteriyle tutarlar mutabık olmalı (base_amount = 110.00 USD, Sales = 100.00 USD, Receipts = 110.00 USD, +10 USD kur farkı).
   */
  test('TC-PAY-037: Çapraz kurlu ödemede (100 EUR @ 1.10 USD) şirket ana para birimi (USD) defteriyle mutabakat sağlanmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-037');

    await test.step('EUR faturası için ödeme ekranını aç ve kur (Exchange Rate) alanının görüntülendiğini doğrula', async () => {
      await loginAsAdmin(page);
      await page.goto(`/admin/payments/${data.invoice_id}/create`);
      await page.waitForLoadState('networkidle');

      const fxGroup = inputGroupByLabel(page, 'Exchange Rate');
      await expect(fxGroup).toBeVisible({ timeout: 15000 });
      await expect(fxGroup).toContainText('1 EUR =');
      await expect(fxGroup).toContainText('USD');

      const fxInput = fxGroup.locator('input').first();
      await fxInput.fill('1.10');
    });

    await test.step('1.10 kurdan 100 EUR ödemeyi kaydet', async () => {
      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
    });

    await test.step('DB ve Dashboard ana para birimi (USD) mutabakatını doğrula (Sales=100 USD, Receipts=110 USD, FX farkı=+10 USD)', async () => {
      const payment = queryDb('latest_payment');
      const invoice = queryDb('invoice', data.invoice_id);
      const totals = queryDb('dashboard_totals');

      expect(Number(payment.amount)).toBe(10000);          // 100.00 EUR
      expect(Number(payment.exchange_rate)).toBeCloseTo(1.1, 2);
      expect(Number(payment.base_amount)).toBe(11000);     // 110.00 USD
      expect(invoice.paid_status).toBe('PAID');
      expect(Number(invoice.base_total)).toBe(10000);      // 100.00 USD
      expect(Number(totals.total_sales)).toBe(10000);      // 100.00 USD
      expect(Number(totals.total_receipts)).toBe(11000);   // 110.00 USD (+10.00 USD realized FX gain)

      await page.goto('/admin/dashboard');
      await page.waitForLoadState('networkidle');
      const appText = await page.locator('main').innerText();
      expect(appText).toContain('100.00'); // Sales
      expect(appText).toContain('110.00'); // Receipts & Net Income
    });
  });

  /**
   * TC-PAY-038: Ödeme kaydedildiğinde müşteriye makbuz postalama (Arka Plan İşi / Job)
   * Ön Koşul: Bildirim ayarı aktif (Notifications ayar ekranı incelenir)
   * Adımlar: Ödeme kaydedilir
   * Beklenen: SendPaymentMail kuyruk işi otomatik çalışmalı ve mail gönderilmelidir.
   */
  test('TC-PAY-038: Ödeme kaydedildiğinde SendPaymentMail otomatik tetiklenip müşteriye makbuz postalanmalıdır', async ({ page }) => {
    const data = seedScenario('tc-pay-038');

    await test.step('Bildirim ayarlarını (Settings -> Notifications) kontrol et', async () => {
      await loginAsAdmin(page);
      await page.goto('/admin/settings/notifications');
      await page.waitForLoadState('networkidle');
    });

    await test.step('Fatura için ödemeyi kaydet', async () => {
      await page.goto(`/admin/payments/${data.invoice_id}/create`);
      await page.waitForLoadState('networkidle');
      await expect(inputGroupByLabel(page, 'Amount').locator('input').first()).toHaveValue(/1,000\.00/);

      await Promise.all([
        page.waitForURL('**/admin/payments/*/view', { timeout: 20000 }),
        page.getByRole('button', { name: /Save Payment/i }).click(),
      ]);
    });

    await test.step('Ödeme kaydı sonrası SendPaymentMail e-postasının otomatik gönderildiğini doğrula (laravel.log)', async () => {
      // Honest verification: Crater has NO automatic payment receipt email setting and Payment::createPayment()
      // NEVER dispatches or sends SendPaymentMail (only GeneratePaymentPdfJob is dispatched).
      const mailLog = queryDb('mail_log');
      expect(
        mailLog.has_mail,
        'Payment::createPayment() (app/Models/Payment.php:145-187) otomatik SendPaymentMail göndermemekte ve Settings -> Notifications altında ödeme makbuzu bildirim ayarı bulunmamaktadır (e-posta yalnızca manuel "Send Payment Receipt" butonu ile senkron gönderilebilir).'
      ).toBe(true);
    });
  });

});

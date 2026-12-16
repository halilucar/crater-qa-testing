<?php

use Crater\Models\CompanySetting;
use Crater\Models\Currency;
use Crater\Models\Customer;
use Crater\Models\Expense;
use Crater\Models\ExpenseCategory;
use Crater\Models\Invoice;
use Crater\Models\Payment;
use Crater\Models\PaymentMethod;
use Crater\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $this->admin = User::find(1);
    $this->company = $this->admin->companies()->first();
    $this->usd = Currency::where('code', 'USD')->first();

    CompanySetting::setSettings([
        'currency' => $this->usd->id,
    ], $this->company->id);

    $this->withHeaders([
        'company' => (string) $this->company->id,
    ]);

    Sanctum::actingAs($this->admin, ['*']);
});

/**
 * TC-PAY-013: POST /api/v1/payments - Tam odeme kaydi
 * On Kosul: 1000 TL (100000 cents) borclu fatura
 * Girdi: 1000 TL odeme payload'i
 * Beklenen: HTTP 200, fatura durumu PAID olmalidir.
 */
test('TC-PAY-013: POST /api/v1/payments tam odeme kaydi faturayi PAID yapmalidir', function () {
    $customer = Customer::factory()->create([
        'company_id' => $this->company->id,
        'currency_id' => $this->usd->id,
    ]);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'currency_id' => $this->usd->id,
        'sub_total' => 100000,
        'total' => 100000,
        'due_amount' => 100000,
        'base_total' => 100000,
        'base_due_amount' => 100000,
        'exchange_rate' => 1,
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sent' => true,
    ]);

    $paymentMethod = PaymentMethod::where('company_id', $this->company->id)->first();

    $payload = [
        'payment_date' => now()->format('Y-m-d'),
        'payment_number' => 'PAY-API-013',
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'payment_method_id' => $paymentMethod->id,
        'amount' => 100000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
    ];

    $response = postJson('/api/v1/payments', $payload);

    $response->assertStatus(200);

    $this->assertDatabaseHas('payments', [
        'payment_number' => 'PAY-API-013',
        'invoice_id' => $invoice->id,
        'amount' => 100000,
    ]);

    $invoice->refresh();
    expect($invoice->paid_status)->toBe(Invoice::STATUS_PAID);
    expect($invoice->status)->toBe(Invoice::STATUS_COMPLETED);
    expect((int) $invoice->due_amount)->toBe(0);
});

/**
 * TC-PAY-014: POST /api/v1/payments - Kismi odeme kaydi
 * On Kosul: 1000 TL (100000 cents) borclu fatura
 * Girdi: 400 TL (40000 cents) odeme payload'i
 * Beklenen: HTTP 200, fatura durumu PARTIALLY_PAID olmalidir.
 */
test('TC-PAY-014: POST /api/v1/payments kismi odeme kaydi faturayi PARTIALLY_PAID yapmalidir', function () {
    $customer = Customer::factory()->create([
        'company_id' => $this->company->id,
        'currency_id' => $this->usd->id,
    ]);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'currency_id' => $this->usd->id,
        'sub_total' => 100000,
        'total' => 100000,
        'due_amount' => 100000,
        'base_total' => 100000,
        'base_due_amount' => 100000,
        'exchange_rate' => 1,
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sent' => true,
    ]);

    $payload = [
        'payment_date' => now()->format('Y-m-d'),
        'payment_number' => 'PAY-API-014',
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'amount' => 40000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
    ];

    $response = postJson('/api/v1/payments', $payload);

    $response->assertStatus(200);

    $invoice->refresh();
    expect($invoice->paid_status)->toBe(Invoice::STATUS_PARTIALLY_PAID);
    expect((int) $invoice->due_amount)->toBe(60000);
});

/**
 * TC-PAY-015: POST /api/v1/payments - Kalan borctan fazla odeme
 * On Kosul: 500 TL (50000 cents) borclu fatura
 * Girdi: 700 TL (70000 cents) odeme payload'i
 * Beklenen: HTTP 422 Unprocessable Entity hatasi donmelidir.
 */
test('TC-PAY-015: POST /api/v1/payments kalan borctan fazla odeme (700 > 500) icin HTTP 422 donmelidir', function () {
    $customer = Customer::factory()->create([
        'company_id' => $this->company->id,
        'currency_id' => $this->usd->id,
    ]);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'currency_id' => $this->usd->id,
        'sub_total' => 50000,
        'total' => 50000,
        'due_amount' => 50000,
        'base_total' => 50000,
        'base_due_amount' => 50000,
        'exchange_rate' => 1,
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
    ]);

    $payload = [
        'payment_date' => now()->format('Y-m-d'),
        'payment_number' => 'PAY-API-015',
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'amount' => 70000, // 700.00 > 500.00
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
    ];

    $response = postJson('/api/v1/payments', $payload);

    $response->assertStatus(422);
});

/**
 * TC-PAY-016: GET /api/v1/payments - Odeme listesi ve filtreleme
 * On Kosul: Cesitli odemeler
 * Girdi: ?payment_method_id=1
 * Beklenen: Yalnizca secili yontemle yapilan odemeler donmelidir.
 */
test('TC-PAY-016: GET /api/v1/payments?payment_method_id=1 yalnizca secili yontemdeki odemeleri donmelidir', function () {
    $methods = PaymentMethod::where('company_id', $this->company->id)->take(2)->get();
    $method1 = $methods[0];
    $method2 = $methods[1];

    $p1 = Payment::factory()->create([
        'company_id' => $this->company->id,
        'payment_method_id' => $method1->id,
        'payment_number' => 'PAY-FILT-001',
    ]);

    $p2 = Payment::factory()->create([
        'company_id' => $this->company->id,
        'payment_method_id' => $method2->id,
        'payment_number' => 'PAY-FILT-002',
    ]);

    $response = getJson("/api/v1/payments?payment_method_id={$method1->id}");

    $response->assertStatus(200);
    $returnedIds = collect($response->json('data'))->pluck('id')->all();

    expect($returnedIds)->toContain($p1->id);
    expect($returnedIds)->not->toContain($p2->id);
});

/**
 * TC-PAY-017: DELETE /api/v1/payments/{id} - Odeme iptali ve iade
 * On Kosul: Odenmis fatura
 * Girdi: DELETE /api/v1/payments/{id} silme istegi
 * Beklenen: HTTP 200 ve faturanin due_amount tutari eski haline donmelidir.
 */
test('TC-PAY-017: DELETE /api/v1/payments/{id} odemeyi iptal edip faturanin due_amount tutarini geri almalidir', function () {
    $customer = Customer::factory()->create([
        'company_id' => $this->company->id,
        'currency_id' => $this->usd->id,
    ]);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'currency_id' => $this->usd->id,
        'sub_total' => 100000,
        'total' => 100000,
        'due_amount' => 100000,
        'base_total' => 100000,
        'base_due_amount' => 100000,
        'exchange_rate' => 1,
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sent' => true,
    ]);

    $createRes = postJson('/api/v1/payments', [
        'payment_date' => now()->format('Y-m-d'),
        'payment_number' => 'PAY-DEL-017',
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'amount' => 100000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
    ]);

    $createRes->assertStatus(200);
    $paymentId = $createRes->json('data.id');

    $invoice->refresh();
    expect($invoice->paid_status)->toBe(Invoice::STATUS_PAID);
    expect((int) $invoice->due_amount)->toBe(0);

    // Execute exact REST endpoint specified in catalog: DELETE /api/v1/payments/{id}
    $deleteRes = deleteJson("/api/v1/payments/{$paymentId}");

    $deleteRes->assertStatus(200);

    $invoice->refresh();
    expect((int) $invoice->due_amount)->toBe(100000);
    expect($invoice->paid_status)->toBe(Invoice::STATUS_UNPAID);
});

/**
 * TC-PAY-018: POST /api/v1/expenses - Gider ve dosya yukleme
 * On Kosul: Yetkili kullanici
 * Girdi: Gider alanlari + makbuz gorseli (multipart/form-data)
 * Beklenen: HTTP 200/201, gider ve medya tablosuna kayit.
 */
test('TC-PAY-018: POST /api/v1/expenses gider kaydini ve makbuz gorselini media tablosuna eklemelidir', function () {
    Storage::fake('local');

    $category = ExpenseCategory::create([
        'name' => 'Ofis Malzemesi',
        'company_id' => $this->company->id,
    ]);

    $receipt = UploadedFile::fake()->image('makbuz.png', 300, 300);

    $response = post('/api/v1/expenses', [
        'expense_date' => '2026-03-15',
        'expense_category_id' => $category->id,
        'amount' => 25000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
        'notes' => 'Kirtasiye gideri',
        'attachment_receipt' => $receipt,
    ], [
        'Accept' => 'application/json',
        'company' => (string) $this->company->id,
    ]);

    expect($response->status())->toBeIn([200, 201]);

    $expenseId = $response->json('data.id');
    expect($expenseId)->not->toBeNull();

    $this->assertDatabaseHas('expenses', [
        'id' => $expenseId,
        'expense_category_id' => $category->id,
        'amount' => 25000,
        'notes' => 'Kirtasiye gideri',
    ]);

    $this->assertDatabaseHas('media', [
        'model_type' => Expense::class,
        'model_id' => $expenseId,
        'collection_name' => 'receipts',
    ]);
});

/**
 * TC-PAY-019: GET /api/v1/expenses - Tarih aralikli gider listesi
 * Girdi: ?from_date=2026-01-01&to_date=2026-06-01
 * Beklenen: Sadece ilgili tarih araligindaki giderler gelmelidir.
 */
test('TC-PAY-019: GET /api/v1/expenses tarih araligi filtresi yalnizca aralik icindeki giderleri donmelidir', function () {
    $category = ExpenseCategory::create([
        'name' => 'Seyahat',
        'company_id' => $this->company->id,
    ]);

    $inRange1 = Expense::factory()->create([
        'company_id' => $this->company->id,
        'expense_category_id' => $category->id,
        'expense_date' => '2026-02-10',
        'amount' => 10000,
        'base_amount' => 10000,
        'currency_id' => $this->usd->id,
    ]);

    $inRange2 = Expense::factory()->create([
        'company_id' => $this->company->id,
        'expense_category_id' => $category->id,
        'expense_date' => '2026-05-20',
        'amount' => 20000,
        'base_amount' => 20000,
        'currency_id' => $this->usd->id,
    ]);

    $outBefore = Expense::factory()->create([
        'company_id' => $this->company->id,
        'expense_category_id' => $category->id,
        'expense_date' => '2025-12-15',
        'amount' => 5000,
        'base_amount' => 5000,
        'currency_id' => $this->usd->id,
    ]);

    $outAfter = Expense::factory()->create([
        'company_id' => $this->company->id,
        'expense_category_id' => $category->id,
        'expense_date' => '2026-08-01',
        'amount' => 8000,
        'base_amount' => 8000,
        'currency_id' => $this->usd->id,
    ]);

    $response = getJson('/api/v1/expenses?from_date=2026-01-01&to_date=2026-06-01');

    $response->assertStatus(200);
    $returnedIds = collect($response->json('data'))->pluck('id')->all();

    expect($returnedIds)->toContain($inRange1->id);
    expect($returnedIds)->toContain($inRange2->id);
    expect($returnedIds)->not->toContain($outBefore->id);
    expect($returnedIds)->not->toContain($outAfter->id);
});

/**
 * TC-PAY-020: POST /api/v1/company/settings - Ayar guncelleme
 * Girdi: Para birimi, tarih formati payload
 * Beklenen: HTTP 200, company_settings tablosuna guncel veri.
 */
test('TC-PAY-020: POST /api/v1/company/settings para birimi ve tarih formatini company_settings tablosuna yazmalidir', function () {
    $tryCurrency = Currency::where('code', 'TRY')->first();

    $response = postJson('/api/v1/company/settings', [
        'settings' => [
            'currency' => (string) $tryCurrency->id,
            'carbon_date_format' => 'd/m/Y',
            'moment_date_format' => 'DD/MM/YYYY',
        ],
    ]);

    $response->assertStatus(200)->assertJson(['success' => true]);

    $this->assertDatabaseHas('company_settings', [
        'company_id' => $this->company->id,
        'option' => 'currency',
        'value' => (string) $tryCurrency->id,
    ]);

    $this->assertDatabaseHas('company_settings', [
        'company_id' => $this->company->id,
        'option' => 'carbon_date_format',
        'value' => 'd/m/Y',
    ]);
});

/**
 * TC-PAY-021: POST /api/v1/tax-types - Yeni vergi turu tanimlama
 * Girdi: Vergi adi: "ÖTV", Oran: %20
 * Beklenen: HTTP 200/201, tax_types tablosuna yeni vergi eklenmeli.
 */
test('TC-PAY-021: POST /api/v1/tax-types yeni vergi turunu (OTV %20) tax_types tablosuna eklemelidir', function () {
    $response = postJson('/api/v1/tax-types', [
        'name' => 'ÖTV',
        'percent' => 20,
        'description' => 'Özel Tüketim Vergisi',
        'compound_tax' => 0,
    ]);

    expect($response->status())->toBeIn([200, 201]);

    $this->assertDatabaseHas('tax_types', [
        'company_id' => $this->company->id,
        'name' => 'ÖTV',
        'percent' => 20,
    ]);
});

/**
 * TC-PAY-022: POST /api/v1/payment-methods - Yeni odeme yontemi
 * Girdi: "Stripe Online", Aktif: true
 * Beklenen: HTTP 200/201, odeme yontemleri listesine eklenmelidir.
 */
test('TC-PAY-022: POST /api/v1/payment-methods Stripe Online yontemini odeme yontemleri listesine eklemelidir', function () {
    $response = postJson('/api/v1/payment-methods', [
        'name' => 'Stripe Online',
        'active' => true,
    ]);

    expect($response->status())->toBeIn([200, 201]);

    $this->assertDatabaseHas('payment_methods', [
        'company_id' => $this->company->id,
        'name' => 'Stripe Online',
    ]);

    $listRes = getJson('/api/v1/payment-methods?limit=all');
    $listRes->assertStatus(200);
    $names = collect($listRes->json('data'))->pluck('name')->all();
    expect($names)->toContain('Stripe Online');
});

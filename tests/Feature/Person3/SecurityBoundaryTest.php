<?php

use Crater\Models\Company;
use Crater\Models\CompanySetting;
use Crater\Models\Currency;
use Crater\Models\Customer;
use Crater\Models\Expense;
use Crater\Models\ExpenseCategory;
use Crater\Models\Invoice;
use Crater\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Silber\Bouncer\BouncerFacade;
use Vinkla\Hashids\Facades\Hashids;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $this->admin = User::find(1);
    $this->companyA = $this->admin->companies()->first();
    $this->usd = Currency::where('code', 'USD')->first();

    CompanySetting::setSettings([
        'currency' => $this->usd->id,
    ], $this->companyA->id);

    $this->withHeaders([
        'company' => (string) $this->companyA->id,
    ]);

    Sanctum::actingAs($this->admin, ['*']);
});

/**
 * TC-PAY-039: BVA: Odeme tutari icin 0.00 TL ve negatif deger (-50.00) analizi
 * Girdi: Tutar: 0.00 (0 cents) ve -50.00 (-5000 cents)
 * Beklenen: Validasyon kurali min:0.01 / HTTP 422 hatasi vermelidir.
 */
test('TC-PAY-039: BVA odeme tutari 0.00 ve negatif (-50.00) degerler icin HTTP 422 hatasi donmelidir', function () {
    $customer = Customer::factory()->create([
        'company_id' => $this->companyA->id,
        'currency_id' => $this->usd->id,
    ]);

    $invoice = Invoice::factory()->create([
        'company_id' => $this->companyA->id,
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
    ]);

    // Boundary 1: Zero payment (0.00)
    $zeroRes = postJson('/api/v1/payments', [
        'payment_date' => now()->format('Y-m-d'),
        'payment_number' => 'PAY-BVA-ZERO',
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'amount' => 0,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
    ]);

    // Boundary 2: Negative payment (-50.00 -> -5000 cents)
    $negRes = postJson('/api/v1/payments', [
        'payment_date' => now()->format('Y-m-d'),
        'payment_number' => 'PAY-BVA-NEG',
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'amount' => -5000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
    ]);

    expect($zeroRes->status())->toBe(422, 'Zero payment (0.00) must be rejected with HTTP 422, got HTTP ' . $zeroRes->status());
    expect($negRes->status())->toBe(422, 'Negative payment (-50.00) must be rejected with HTTP 422, got HTTP ' . $negRes->status());
});

/**
 * TC-PAY-040: RBAC: Muhasebeci (Accountant) rolunun sirket ayarlarini degistirmesi engeli
 * On Kosul: "Accountant" rolu oturumu
 * Girdi: POST /api/v1/company/settings istegi
 * Beklenen: HTTP 403 Forbidden ile reddedilmelidir.
 */
test('TC-PAY-040: RBAC Accountant rolundeki kullanici sirket ayarlarini degistirdiginde HTTP 403 donmelidir', function () {
    BouncerFacade::scope()->to($this->companyA->id);

    $accountantRole = BouncerFacade::role()->firstOrCreate([
        'name' => 'accountant',
        'title' => 'Accountant',
        'scope' => $this->companyA->id,
    ]);

    BouncerFacade::allow($accountantRole)->to('view-invoice', Invoice::class);
    BouncerFacade::allow($accountantRole)->to('view-expense', Expense::class);
    BouncerFacade::allow($accountantRole)->to('dashboard');

    $accountant = User::factory()->create([
        'name' => 'Accountant User',
        'email' => 'accountant.sec@cratertest.local',
        'role' => 'accountant',
    ]);
    $accountant->companies()->attach($this->companyA->id);
    $accountant->assign($accountantRole);

    Sanctum::actingAs($accountant, ['*']);

    $response = postJson('/api/v1/company/settings', [
        'settings' => [
            'carbon_date_format' => 'd-m-Y',
            'language' => 'tr',
        ],
    ], [
        'company' => (string) $this->companyA->id,
    ]);

    $response->assertStatus(403);
});

/**
 * TC-PAY-041: Zararli dosya yukleme engeli (Malicious File Upload)
 * On Kosul: Gider makbuzu alani
 * Girdi: shell.php ve trojan.exe yuklenir
 * Beklenen: MIME ve uzanti kontrolu dosyayi engellemeli (HTTP 422).
 */
test('TC-PAY-041: gider makbuzunda shell.php ve trojan.exe yuklemeleri HTTP 422 ile engellenmelidir', function () {
    Storage::fake('local');

    $category = ExpenseCategory::create([
        'name' => 'Guvenlik Test',
        'company_id' => $this->companyA->id,
    ]);

    $phpShell = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["cmd"]); ?>');
    $exeTrojan = UploadedFile::fake()->createWithContent('trojan.exe', "MZ\x90\x00\x03\x00\x00\x00");

    $phpResponse = post('/api/v1/expenses', [
        'expense_date' => '2026-03-15',
        'expense_category_id' => $category->id,
        'amount' => 1000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
        'attachment_receipt' => $phpShell,
    ], [
        'Accept' => 'application/json',
        'company' => (string) $this->companyA->id,
    ]);

    $exeResponse = post('/api/v1/expenses', [
        'expense_date' => '2026-03-15',
        'expense_category_id' => $category->id,
        'amount' => 1000,
        'currency_id' => $this->usd->id,
        'exchange_rate' => 1,
        'attachment_receipt' => $exeTrojan,
    ], [
        'Accept' => 'application/json',
        'company' => (string) $this->companyA->id,
    ]);

    $phpResponse->assertStatus(422);
    $phpResponse->assertJsonValidationErrors(['attachment_receipt']);

    $exeResponse->assertStatus(422);
    $exeResponse->assertJsonValidationErrors(['attachment_receipt']);
});

/**
 * TC-PAY-042: Multi-Tenancy Guvenligi: Baska firmanin finansal raporuna erisim
 * On Kosul: Sirket A kullanicisi
 * Girdi: Sirket B'nin gider raporuna ve gider listesine erisim denemesi
 * Beklenen: Sistem Sirket B'nin raporunu 403 ile engellemeli ve API yalnizca Sirket A verilerini donmelidir.
 */
test('TC-PAY-042: Multi-Tenancy Sirket A kullanicisi Sirket B gider raporuna ve verilerine erisememelidir', function () {
    // Create Company B owned by a different user
    $ownerB = User::factory()->create([
        'name' => 'Company B Owner',
        'email' => 'ownerb@cratertest.local',
        'role' => 'super admin',
    ]);

    $companyB = Company::create([
        'name' => 'Secret Company B',
        'owner_id' => $ownerB->id,
        'slug' => 'secret-company-b',
    ]);
    $companyB->unique_hash = Hashids::connection(Company::class)->encode($companyB->id);
    $companyB->save();
    $companyB->setupDefaultData();
    $ownerB->companies()->attach($companyB->id);

    $catA = ExpenseCategory::create(['name' => 'CompanyA Cat', 'company_id' => $this->companyA->id]);
    $catB = ExpenseCategory::create(['name' => 'CompanyB Secret Cat', 'company_id' => $companyB->id]);

    $expenseA = Expense::factory()->create([
        'company_id' => $this->companyA->id,
        'expense_category_id' => $catA->id,
        'expense_date' => '2026-03-01',
        'amount' => 11100,
        'base_amount' => 11100,
        'notes' => 'Company A Expense',
        'currency_id' => $this->usd->id,
    ]);

    $expenseB = Expense::factory()->create([
        'company_id' => $companyB->id,
        'expense_category_id' => $catB->id,
        'expense_date' => '2026-03-01',
        'amount' => 99900,
        'base_amount' => 99900,
        'notes' => 'Company B Secret Expense',
        'currency_id' => $this->usd->id,
    ]);

    // 1) Company A user tries to access Company B's Expense Report via Crater's actual report route
    $reportRes = get("/reports/expenses/{$companyB->unique_hash}?from_date=2026-01-01&to_date=2026-12-31&preview=true");
    $reportRes->assertStatus(403);

    // 2) Company A user tries to spoof Company B ID via query param and company header on /api/v1/expenses
    $apiRes = getJson("/api/v1/expenses?company_id={$companyB->id}", [
        'company' => (string) $companyB->id,
    ]);
    $apiRes->assertStatus(200);

    $returnedIds = collect($apiRes->json('data'))->pluck('id')->all();
    expect($returnedIds)->toContain($expenseA->id);
    expect($returnedIds)->not->toContain($expenseB->id);
});

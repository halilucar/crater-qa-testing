<?php

use Crater\Http\Controllers\V1\Admin\Dashboard\DashboardController;
use Crater\Http\Requests\CompanyRequest;
use Crater\Http\Requests\ExpenseRequest;
use Crater\Http\Requests\PaymentRequest;
use Crater\Models\Company;
use Crater\Models\CompanySetting;
use Crater\Models\Currency;
use Crater\Models\Customer;
use Crater\Models\Expense;
use Crater\Models\ExpenseCategory;
use Crater\Models\Invoice;
use Crater\Models\Payment;
use Crater\Models\PaymentMethod;
use Crater\Models\User;
use Crater\Services\SerialNumberFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;
use Silber\Bouncer\BouncerFacade;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $this->admin = User::find(1);
    $this->company = $this->admin->companies()->first();

    CompanySetting::setSettings([
        'currency' => Currency::where('code', 'USD')->first()->id,
    ], $this->company->id);

    Sanctum::actingAs($this->admin, ['*']);
    request()->headers->set('company', (string) $this->company->id);
    BouncerFacade::scope()->to($this->company->id);
});

/**
 * TC-PAY-001: Kismi odeme sonrasi kalan borc (due_amount) hesabi
 * On Kosul: Fatura: 1500 TL (150000 cents)
 * Girdi: Odeme: 600 TL (60000 cents)
 * Beklenen: Fatura kalan tutari tam 900 TL (90000 cents) olmalidir.
 */
test('TC-PAY-001: kismi odeme sonrasi kalan borc (due_amount) tam 90000 cents hesaplanmalidir', function () {
    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
        'sub_total' => 150000,
        'total' => 150000,
        'due_amount' => 150000,
        'base_total' => 150000,
        'base_due_amount' => 150000,
        'exchange_rate' => 1,
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sent' => true,
    ]);

    $invoice->subtractInvoicePayment(60000);
    $invoice->refresh();

    expect((int) $invoice->due_amount)->toBe(90000);
    expect((int) $invoice->base_due_amount)->toBe(90000);
    expect($invoice->paid_status)->toBe(Invoice::STATUS_PARTIALLY_PAID);
});

/**
 * TC-PAY-002: Fazla odeme (Overpayment) engelleme mantigi
 * On Kosul: Fatura borcu: 500 TL (50000 cents)
 * Girdi: Girilen odeme: 501 TL (50100 cents)
 * Beklenen: Validasyon kurali basarisiz olmalidir (amount <= due_amount).
 */
test('TC-PAY-002: kalan borctan fazla odeme (501 > 500) validasyon kurali tarafindan reddedilmelidir', function () {
    $invoice = Invoice::factory()->create([
        'company_id' => $this->company->id,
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
        'customer_id' => $invoice->customer_id,
        'invoice_id' => $invoice->id,
        'payment_number' => 'PAY-OVERPAY-001',
        'amount' => 50100, // 501.00 > 500.00 due_amount
        'payment_method_id' => PaymentMethod::where('company_id', $this->company->id)->first()->id,
    ];

    $formRequest = PaymentRequest::create('/api/v1/payments', 'POST', $payload);
    $formRequest->headers->set('company', (string) $this->company->id);
    $formRequest->setUserResolver(fn () => $this->admin);

    $validator = Validator::make($payload, $formRequest->rules());

    expect($validator->fails())
        ->toBeTrue('PaymentRequest validation MUST reject overpayment (50100 > due_amount 50000), but Crater PaymentRequest::rules() has no amount <= due_amount check.');
});

/**
 * TC-PAY-003: Coklu para birimi capraz kur donusturucu formulu
 * On Kosul: Sirket para birimi USD, Odeme: 100 EUR (10000 cents), Kur: 1.08 USD
 * Beklenen: Hedef karsilik (base_amount) 108.00 USD (10800 cents) hesaplanmalidir.
 */
test('TC-PAY-003: coklu para birimi capraz kur donusturucusu 100 EUR * 1.08 = 108.00 USD hesaplamalidir', function () {
    $usd = Currency::where('code', 'USD')->first();
    $eur = Currency::where('code', 'EUR')->first();

    CompanySetting::setSettings(['currency' => $usd->id], $this->company->id);

    $customer = Customer::factory()->create([
        'company_id' => $this->company->id,
        'currency_id' => $eur->id,
    ]);

    $input = [
        'payment_date' => now()->format('Y-m-d'),
        'customer_id' => $customer->id,
        'payment_number' => 'PAY-FX-001',
        'amount' => 10000, // 100.00 EUR
        'currency_id' => $eur->id,
        'exchange_rate' => 1.08,
    ];

    $formRequest = PaymentRequest::create('/api/v1/payments', 'POST', $input);
    $formRequest->headers->set('company', (string) $this->company->id);
    $formRequest->setUserResolver(fn () => $this->admin);
    $formRequest->setContainer(app());
    $formRequest->setRedirector(app('redirect'));
    $formRequest->validateResolved();

    $payload = $formRequest->getPaymentPayload();

    expect((float) $payload['exchange_rate'])->toBe(1.08);
    expect((int) round($payload['base_amount']))->toBe(10800);
    expect((int) $payload['currency_id'])->toBe((int) $eur->id);
});

/**
 * TC-PAY-004: Gider (Expense) vergi dahil/haric net tutar hesabi
 * On Kosul: Gider brut: 118 TL, Vergi orani: %18 dahil
 * Beklenen: Net gider: 100 TL, Vergi: 18 TL ayristirilmalidir.
 */
test('TC-PAY-004: gider (Expense) modeli vergi dahil brut tutardan net tutar ve vergi ayristirmasini desteklemelidir', function () {
    $hasExpenseTaxColumn = Schema::hasColumn('expenses', 'tax')
        || Schema::hasColumn('expenses', 'tax_amount')
        || Schema::hasColumn('expenses', 'tax_rate')
        || Schema::hasColumn('expenses', 'net_amount');

    $hasExpenseTaxMethod = method_exists(Expense::class, 'taxes')
        || method_exists(Expense::class, 'calculateNetAmount')
        || method_exists(Expense::class, 'getNetAmountAttribute')
        || method_exists(Expense::class, 'getTaxAmountAttribute');

    expect($hasExpenseTaxColumn || $hasExpenseTaxMethod)
        ->toBeTrue('Crater Expense model and expenses table have NO tax columns, NO tax relationship, and NO tax-inclusive net/tax decomposition logic.');
});

/**
 * TC-PAY-005: Kategori bazli toplam gider agregasyon fonksiyonu
 * On Kosul: "Ofis" kategorisinde 3 gider (100 TL, 250 TL, 150 TL)
 * Beklenen: Kategori toplami 500 TL (50000 cents) hesaplanmalidir.
 */
test('TC-PAY-005: kategori bazli toplam gider agregasyonu Ofis kategorisi icin 50000 cents hesaplamalidir', function () {
    $officeCategory = ExpenseCategory::create([
        'name' => 'Ofis',
        'company_id' => $this->company->id,
    ]);

    $otherCategory = ExpenseCategory::create([
        'name' => 'Ulasim',
        'company_id' => $this->company->id,
    ]);

    $usd = Currency::where('code', 'USD')->first();

    foreach ([10000, 25000, 15000] as $amt) {
        Expense::factory()->create([
            'company_id' => $this->company->id,
            'expense_category_id' => $officeCategory->id,
            'amount' => $amt,
            'base_amount' => $amt,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
        ]);
    }

    Expense::factory()->create([
        'company_id' => $this->company->id,
        'expense_category_id' => $otherCategory->id,
        'amount' => 9900,
        'base_amount' => 9900,
        'exchange_rate' => 1,
        'currency_id' => $usd->id,
    ]);

    $aggregated = Expense::with('category')
        ->whereCompanyId($this->company->id)
        ->expensesAttributes()
        ->get();

    $officeAgg = $aggregated->firstWhere('expense_category_id', $officeCategory->id);

    expect($officeAgg)->not->toBeNull();
    expect((int) $officeAgg->expenses_count)->toBe(3);
    expect((int) $officeAgg->total_amount)->toBe(50000);
});

/**
 * TC-PAY-006: Odeme seri numarasi (PAY-000001) otomatik artisi
 * On Kosul: Son odeme: PAY-000045 (sequence_number = 45)
 * Beklenen: Yeni numara PAY-000046 uretilmelidir.
 */
test('TC-PAY-006: SerialNumberFormatter son odeme PAY-000045 sonrasi PAY-000046 uretmelidir', function () {
    CompanySetting::setSettings([
        'payment_number_format' => '{{SERIES:PAY}}{{DELIMITER:-}}{{SEQUENCE:6}}',
    ], $this->company->id);

    Payment::factory()->create([
        'company_id' => $this->company->id,
        'payment_number' => 'PAY-000045',
        'sequence_number' => 45,
    ]);

    $nextNumber = (new SerialNumberFormatter())
        ->setModel(new Payment())
        ->setCompany($this->company->id)
        ->getNextNumber();

    expect($nextNumber)->toBe('PAY-000046');
});

/**
 * TC-PAY-007: Odeme yontemi gecerlilik kontrolu (ECP)
 * Girdi: Gecerli: "Bank Transfer", Gecersiz: "Fake"
 * Beklenen: Gecersiz odeme yontemi reddedilmelidir.
 */
test('TC-PAY-007: gecersiz odeme yontemi (Fake) PaymentRequest validasyonu tarafindan reddedilmelidir', function () {
    $customer = Customer::factory()->create(['company_id' => $this->company->id]);
    $bankTransfer = PaymentMethod::where('company_id', $this->company->id)
        ->where('name', 'Bank Transfer')
        ->first();

    expect($bankTransfer)->not->toBeNull();

    $validData = [
        'payment_date' => now()->format('Y-m-d'),
        'customer_id' => $customer->id,
        'payment_number' => 'PAY-PM-VALID',
        'amount' => 10000,
        'payment_method_id' => $bankTransfer->id,
    ];

    $validReq = PaymentRequest::create('/api/v1/payments', 'POST', $validData);
    $validReq->headers->set('company', (string) $this->company->id);
    expect(Validator::make($validData, $validReq->rules())->passes())->toBeTrue();

    $invalidData = array_merge($validData, [
        'payment_number' => 'PAY-PM-INVALID',
        'payment_method_id' => 'Fake',
    ]);

    $invalidReq = PaymentRequest::create('/api/v1/payments', 'POST', $invalidData);
    $invalidReq->headers->set('company', (string) $this->company->id);

    $invalidValidator = Validator::make($invalidData, $invalidReq->rules());

    expect($invalidValidator->fails())
        ->toBeTrue('PaymentRequest must reject invalid payment_method_id ("Fake"), but rules() only specifies ["nullable"] without integer/exists checks.');
});

/**
 * TC-PAY-008: Para birimi basamak (Precision) formatlayici
 * On Kosul: JPY (0 basamak), USD (2 basamak)
 * Girdi: Tutar: 100.50 (10050 cents)
 * Beklenen: JPY icin 101/100 yuvarlanmali, USD icin $100.50 olmalidir.
 */
test('TC-PAY-008: format_money_pdf JPY icin 0 basamak yuvarlama ve USD icin $100.50 uretmelidir', function () {
    $jpy = Currency::where('code', 'JPY')->first();
    $usd = Currency::where('code', 'USD')->first();

    expect((int) $jpy->precision)->toBe(0);
    expect((int) $usd->precision)->toBe(2);

    $formattedJpy = strip_tags(format_money_pdf(10050, $jpy));
    $formattedUsd = strip_tags(format_money_pdf(10050, $usd));

    expect($formattedJpy)->toBeIn(['¥101', '¥100']);
    expect($formattedUsd)->toBe('$100.50');
});

/**
 * TC-PAY-009: Vergi kimlik numarasi (VKN/TCKN) format kontrolu
 * On Kosul: Sirket ayarlari modeli
 * Girdi: 10 haneli VKN / 11 haneli TCKN disi gecersiz degerler
 * Beklenen: Format kurallarina uymayan deger hata vermelidir.
 */
test('TC-PAY-009: sirket ayarlari VKN/TCKN alanini ve format dogrulamasini desteklemelidir', function () {
    $companyReq = new CompanyRequest();
    $rules = $companyReq->rules();

    $hasTaxIdColumn = Schema::hasColumn('companies', 'tax_id')
        || Schema::hasColumn('companies', 'vkn')
        || Schema::hasColumn('companies', 'tckn')
        || Schema::hasColumn('companies', 'vat_number');

    $hasTaxIdValidation = array_key_exists('tax_id', $rules)
        || array_key_exists('vkn', $rules)
        || array_key_exists('tckn', $rules)
        || array_key_exists('vat_number', $rules);

    expect($hasTaxIdColumn && $hasTaxIdValidation)
        ->toBeTrue('Crater Company model and CompanyRequest have NO VKN/TCKN/tax_id schema column and NO 10/11-digit format validation rule.');
});

/**
 * TC-PAY-010: Gider makbuzu dosya uzantisi (MIME type) filtresi
 * Girdi: Yuklenen: receipt.pdf vs script.exe (ve image/office sinirlari)
 * Beklenen: Sadece image/* ve application/pdf onaylanmalidir.
 */
test('TC-PAY-010: gider makbuzu MIME filtresi yalnizca image/* ve application/pdf turlerini kabul etmelidir', function () {
    $category = ExpenseCategory::create(['name' => 'Genel', 'company_id' => $this->company->id]);
    $usd = Currency::where('code', 'USD')->first();

    $basePayload = [
        'expense_date' => now()->format('Y-m-d'),
        'expense_category_id' => $category->id,
        'amount' => 5000,
        'currency_id' => $usd->id,
        'exchange_rate' => 1,
    ];

    $makeValidator = function ($file) use ($basePayload) {
        $data = array_merge($basePayload, ['attachment_receipt' => $file]);
        $req = ExpenseRequest::create('/api/v1/expenses', 'POST', $data);
        $req->headers->set('company', (string) $this->company->id);
        return Validator::make($data, $req->rules());
    };

    // 1) PDF must pass
    $pdfFile = UploadedFile::fake()->create('receipt.pdf', 50, 'application/pdf');
    expect($makeValidator($pdfFile)->passes())->toBeTrue('PDF receipt should be allowed');

    // 2) Image must pass
    $pngFile = UploadedFile::fake()->image('receipt.png');
    expect($makeValidator($pngFile)->passes())->toBeTrue('PNG image receipt should be allowed');

    // 3) Executable (.exe) must be rejected
    $exeFile = UploadedFile::fake()->create('script.exe', 50, 'application/x-msdownload');
    expect($makeValidator($exeFile)->fails())->toBeTrue('Executable script.exe must be rejected');

    // 4) Strict whitelist check: Requirement states ONLY image/* and application/pdf should be allowed
    $docxFile = UploadedFile::fake()->create('document.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    expect($makeValidator($docxFile)->fails())
        ->toBeTrue('Requirement specifies ONLY image/* and application/pdf should be accepted, but ExpenseRequest::rules() permits doc,docx,xls,xlsx,ppt,pptx.');
});

/**
 * TC-PAY-011: Bouncer / RBAC yetki kontrol fonksiyonu
 * On Kosul: User yetkileri
 * Girdi: "Accountant" kullanicisi fatura silebilir mi?
 * Beklenen: Yetki matrisinde tanimli degilse false donmelidir.
 */
test('TC-PAY-011: Accountant rolundeki kullanici icin fatura silme yetkisi false donmelidir', function () {
    BouncerFacade::scope()->to($this->company->id);

    $accountantRole = BouncerFacade::role()->firstOrCreate([
        'name' => 'accountant',
        'title' => 'Accountant',
        'scope' => $this->company->id,
    ]);

    // Accountant has view/payment/expense abilities, NOT delete-invoice
    BouncerFacade::allow($accountantRole)->to('view-invoice', Invoice::class);
    BouncerFacade::allow($accountantRole)->to('view-payment', Payment::class);
    BouncerFacade::allow($accountantRole)->to('create-payment', Payment::class);
    BouncerFacade::allow($accountantRole)->to('view-expense', Expense::class);

    $accountant = User::factory()->create([
        'name' => 'Muhasebeci Test',
        'email' => 'accountant.unit@cratertest.local',
        'role' => 'accountant',
    ]);
    $accountant->companies()->attach($this->company->id);
    $accountant->assign($accountantRole);

    $invoice = Invoice::factory()->create(['company_id' => $this->company->id]);

    // Act as accountant so BouncerFacade checks the authenticated user
    $this->actingAs($accountant);
    BouncerFacade::scope()->to($this->company->id);

    expect($accountant->can('view-invoice', Invoice::class))->toBeTrue();
    expect($accountant->can('delete-invoice', Invoice::class))->toBeFalse();
    expect($accountant->can('delete', $invoice))->toBeFalse();
});

/**
 * TC-PAY-012: Net Kar/Zarar (Gelir - Gider) hesaplama algoritmasi
 * On Kosul: Toplam tahsilat: 10.000 TL (1000000 cents), Gider: 4.000 TL (400000 cents)
 * Beklenen: Net kar 6.000 TL (600000 cents) hesaplanmalidir.
 */
test('TC-PAY-012: net kar/zarar algoritmasi 10000 TL gelir - 4000 TL gider = 6000 TL hesaplamalidir', function () {
    $usd = Currency::where('code', 'USD')->first();
    $today = now()->format('Y-m-d');

    Payment::factory()->create([
        'company_id' => $this->company->id,
        'payment_date' => $today,
        'amount' => 1000000, // 10,000.00
        'base_amount' => 1000000,
        'exchange_rate' => 1,
        'currency_id' => $usd->id,
    ]);

    Expense::factory()->create([
        'company_id' => $this->company->id,
        'expense_date' => $today,
        'amount' => 400000, // 4,000.00
        'base_amount' => 400000,
        'exchange_rate' => 1,
        'currency_id' => $usd->id,
    ]);

    $req = Request::create('/api/v1/dashboard', 'GET');
    $req->headers->set('company', (string) $this->company->id);
    $req->setUserResolver(fn () => $this->admin);

    $controller = new DashboardController();
    $response = $controller($req);
    $data = $response->getData(true);

    expect((int) $data['total_receipts'])->toBe(1000000);
    expect((int) $data['total_expenses'])->toBe(400000);
    expect((int) $data['total_net_income'])->toBe(600000);
});

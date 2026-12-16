<?php
/**
 * Deterministic SQLite Database Seeder for Playwright UI & System Tests (Person 3)
 * Usage: php seed.php <scenario>
 * Outputs JSON metadata (IDs, numbers, credentials) to stdout.
 */

require __DIR__ . '/../../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Carbon\Carbon;
use Crater\Models\CompanySetting;
use Crater\Models\Currency;
use Crater\Models\Customer;
use Crater\Models\Expense;
use Crater\Models\ExpenseCategory;
use Crater\Models\Invoice;
use Crater\Models\Payment;
use Crater\Models\PaymentMethod;
use Crater\Models\User;
use Illuminate\Support\Facades\Artisan;
use Silber\Bouncer\BouncerFacade;
use Vinkla\Hashids\Facades\Hashids;

$scenario = $argv[1] ?? 'base';

// Clear laravel.log for clean mail/log inspection
$logPath = storage_path('logs/laravel.log');
if (file_exists($logPath)) {
    file_put_contents($logPath, '');
}

// Fresh SQLite migrate + seed + DemoSeeder
Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

$admin = User::find(1);
$company = $admin->companies()->first();
$usd = Currency::where('code', 'USD')->first();
$eur = Currency::where('code', 'EUR')->first();
$try = Currency::where('code', 'TRY')->first();

// Set company currency to USD cleanly
CompanySetting::setSettings([
    'currency' => (string) $usd->id,
    'carbon_date_format' => 'Y-m-d',
    'moment_date_format' => 'YYYY-MM-DD',
    'fiscal_year' => '1-12',
], $company->id);

BouncerFacade::scope()->to($company->id);

$paymentMethods = PaymentMethod::where('company_id', $company->id)->get();
$bankTransfer = $paymentMethods->firstWhere('name', 'Bank Transfer') ?? $paymentMethods->first();
$cash = $paymentMethods->firstWhere('name', 'Cash') ?? $paymentMethods->first();

$result = [
    'scenario' => $scenario,
    'company_id' => $company->id,
    'admin' => [
        'email' => 'admin@craterapp.com',
        'password' => 'crater@123',
    ],
    'currencies' => [
        'USD' => $usd->id,
        'EUR' => $eur->id,
        'TRY' => $try->id,
    ],
];

function createSentInvoice($company, $customer, $currency, $number, $seq, $amountCents, $exchangeRate = 1.0, $date = null)
{
    $date = $date ?? Carbon::now()->format('Y-m-d');
    $invoice = Invoice::create([
        'invoice_date' => $date,
        'due_date' => Carbon::parse($date)->addDays(15)->format('Y-m-d'),
        'invoice_number' => $number,
        'sequence_number' => $seq,
        'customer_sequence_number' => $seq,
        'reference_number' => $number,
        'template_name' => 'invoice1',
        'status' => Invoice::STATUS_SENT,
        'paid_status' => Invoice::STATUS_UNPAID,
        'sent' => true,
        'tax_per_item' => 'NO',
        'discount_per_item' => 'NO',
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'currency_id' => $currency->id,
        'exchange_rate' => $exchangeRate,
        'sub_total' => $amountCents,
        'total' => $amountCents,
        'due_amount' => $amountCents,
        'discount_type' => 'fixed',
        'discount_val' => 0,
        'discount' => 0,
        'tax' => 0,
        'base_discount_val' => 0,
        'base_sub_total' => (int) round($amountCents * $exchangeRate),
        'base_total' => (int) round($amountCents * $exchangeRate),
        'base_tax' => 0,
        'base_due_amount' => (int) round($amountCents * $exchangeRate),
        'creator_id' => 1,
    ]);

    $invoice->unique_hash = Hashids::connection(Invoice::class)->encode($invoice->id);
    $invoice->save();

    $invoice->items()->create([
        'name' => 'Consulting Service',
        'description' => 'Software QA Consulting',
        'company_id' => $company->id,
        'quantity' => 1,
        'price' => $amountCents,
        'discount_type' => 'fixed',
        'discount_val' => 0,
        'discount' => 0,
        'tax' => 0,
        'total' => $amountCents,
        'exchange_rate' => $exchangeRate,
        'base_price' => (int) round($amountCents * $exchangeRate),
        'base_discount_val' => 0,
        'base_tax' => 0,
        'base_total' => (int) round($amountCents * $exchangeRate),
    ]);

    return $invoice;
}

switch ($scenario) {
    case 'tc-pay-023':
    case 'tc-pay-024':
    case 'tc-pay-025':
    case 'tc-pay-033':
    case 'tc-pay-038':
        $customer = Customer::create([
            'name' => 'Acme Corporation',
            'email' => 'billing@acme.test',
            'company_id' => $company->id,
            'currency_id' => $usd->id,
            'creator_id' => 1,
        ]);

        // Invoice: 1000.00 (100000 cents) SENT & UNPAID
        $invoice = createSentInvoice($company, $customer, $usd, 'INV-000001', 1, 100000);

        $result['customer_id'] = $customer->id;
        $result['customer_name'] = $customer->name;
        $result['invoice_id'] = $invoice->id;
        $result['invoice_number'] = $invoice->invoice_number;
        $result['due_amount'] = $invoice->due_amount;
        $result['bank_transfer_id'] = $bankTransfer->id;
        break;

    case 'tc-pay-026':
        $cat = ExpenseCategory::create(['name' => 'Ofis Giderleri', 'company_id' => $company->id]);
        $result['category_id'] = $cat->id;
        $result['category_name'] = $cat->name;
        break;

    case 'tc-pay-027':
    case 'tc-pay-028':
        $customer = Customer::create([
            'name' => 'Dashboard Customer',
            'email' => 'dash@acme.test',
            'company_id' => $company->id,
            'currency_id' => $usd->id,
            'creator_id' => 1,
        ]);

        $thisYearDate = Carbon::now()->format('Y-m-d');
        $prevYearDate = Carbon::now()->subYear()->format('Y-m-d');

        // Current Year: Sales 5000.00, Paid 3000.00 -> Due 2000.00, Expense 1000.00 -> Net Income 2000.00
        $invCurr = createSentInvoice($company, $customer, $usd, 'INV-CURR-01', 1, 500000, 1.0, $thisYearDate);
        $invCurr->subtractInvoicePayment(300000);
        Payment::create([
            'payment_date' => $thisYearDate,
            'payment_number' => 'PAY-000001',
            'sequence_number' => 1,
            'customer_sequence_number' => 1,
            'customer_id' => $customer->id,
            'invoice_id' => $invCurr->id,
            'payment_method_id' => $bankTransfer->id,
            'amount' => 300000,
            'base_amount' => 300000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'unique_hash' => Hashids::connection(Payment::class)->encode(1),
        ]);

        $cat = ExpenseCategory::create(['name' => 'Operasyon', 'company_id' => $company->id]);
        Expense::create([
            'expense_date' => $thisYearDate,
            'expense_category_id' => $cat->id,
            'amount' => 100000,
            'base_amount' => 100000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'notes' => 'Current year operational expense',
        ]);

        // Previous Year: Sales 2500.00, Paid 2500.00, Expense 500.00 -> Net Income 2000.00
        $invPrev = createSentInvoice($company, $customer, $usd, 'INV-PREV-01', 2, 250000, 1.0, $prevYearDate);
        $invPrev->subtractInvoicePayment(250000);
        Payment::create([
            'payment_date' => $prevYearDate,
            'payment_number' => 'PAY-000002',
            'sequence_number' => 2,
            'customer_sequence_number' => 2,
            'customer_id' => $customer->id,
            'invoice_id' => $invPrev->id,
            'payment_method_id' => $bankTransfer->id,
            'amount' => 250000,
            'base_amount' => 250000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'unique_hash' => Hashids::connection(Payment::class)->encode(2),
        ]);
        Expense::create([
            'expense_date' => $prevYearDate,
            'expense_category_id' => $cat->id,
            'amount' => 50000,
            'base_amount' => 50000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'notes' => 'Previous year expense',
        ]);

        $result['expected_this_year'] = [
            'due_amount' => 200000,
            'sales' => 500000,
            'receipts' => 300000,
            'expenses' => 100000,
            'net_income' => 200000,
        ];
        $result['expected_prev_year'] = [
            'sales' => 250000,
            'receipts' => 250000,
            'expenses' => 50000,
            'net_income' => 200000,
        ];
        break;

    case 'tc-pay-029':
        // Zero transactions company to test currency preference setting
        break;

    case 'tc-pay-030':
        // Create Accountant role in company scope so it can be assigned in Users Create form
        $accountantRole = BouncerFacade::role()->firstOrCreate([
            'name' => 'Accountant',
            'title' => 'Accountant',
            'scope' => $company->id,
        ]);
        BouncerFacade::allow($accountantRole)->to('view-invoice', Invoice::class);
        BouncerFacade::allow($accountantRole)->to('view-payment', Payment::class);
        BouncerFacade::allow($accountantRole)->to('view-expense', Expense::class);
        $result['role_name'] = 'Accountant';
        break;

    case 'tc-pay-031':
    case 'tc-pay-035':
        $customer = Customer::create([
            'name' => 'Paid Invoice Customer',
            'email' => 'paid@acme.test',
            'company_id' => $company->id,
            'currency_id' => $usd->id,
            'creator_id' => 1,
        ]);

        $invoice = createSentInvoice($company, $customer, $usd, 'INV-000001', 1, 100000);
        $invoice->subtractInvoicePayment(100000); // Now PAID, due_amount = 0

        $payment = Payment::create([
            'payment_date' => Carbon::now()->format('Y-m-d'),
            'payment_number' => 'PAY-000001',
            'sequence_number' => 1,
            'customer_sequence_number' => 1,
            'customer_id' => $customer->id,
            'invoice_id' => $invoice->id,
            'payment_method_id' => $bankTransfer->id,
            'amount' => 100000,
            'base_amount' => 100000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
        ]);
        $payment->unique_hash = Hashids::connection(Payment::class)->encode($payment->id);
        $payment->save();

        $result['invoice_id'] = $invoice->id;
        $result['payment_id'] = $payment->id;
        $result['payment_number'] = $payment->payment_number;
        $result['payment_hash'] = $payment->unique_hash;
        break;

    case 'tc-pay-032':
        $catFood = ExpenseCategory::create(['name' => 'Yemek', 'company_id' => $company->id]);
        $catTravel = ExpenseCategory::create(['name' => 'Ulaşım', 'company_id' => $company->id]);

        Expense::create([
            'expense_date' => Carbon::now()->format('Y-m-d'),
            'expense_category_id' => $catFood->id,
            'amount' => 15000,
            'base_amount' => 15000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'notes' => 'Ekip ogle yemegi',
        ]);
        Expense::create([
            'expense_date' => Carbon::now()->format('Y-m-d'),
            'expense_category_id' => $catFood->id,
            'amount' => 22000,
            'base_amount' => 22000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'notes' => 'Musteri aksam yemegi',
        ]);
        Expense::create([
            'expense_date' => Carbon::now()->format('Y-m-d'),
            'expense_category_id' => $catTravel->id,
            'amount' => 85000,
            'base_amount' => 85000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
            'notes' => 'Ucak bileti',
        ]);
        $result['food_category'] = 'Yemek';
        $result['travel_category'] = 'Ulaşım';
        break;

    case 'tc-pay-034':
        $customer = Customer::create([
            'name' => 'Multi Invoice Client',
            'email' => 'multi@acme.test',
            'company_id' => $company->id,
            'currency_id' => $usd->id,
            'creator_id' => 1,
        ]);

        $inv1 = createSentInvoice($company, $customer, $usd, 'INV-000001', 1, 50000);
        $inv2 = createSentInvoice($company, $customer, $usd, 'INV-000002', 2, 100000);

        $result['customer_id'] = $customer->id;
        $result['customer_name'] = $customer->name;
        $result['invoice1_id'] = $inv1->id;
        $result['invoice1_number'] = $inv1->invoice_number;
        $result['invoice2_id'] = $inv2->id;
        $result['invoice2_number'] = $inv2->invoice_number;
        break;

    case 'tc-pay-036':
        $customer = Customer::create([
            'name' => 'Income Client',
            'email' => 'income@acme.test',
            'company_id' => $company->id,
            'currency_id' => $usd->id,
            'creator_id' => 1,
        ]);

        $inv = createSentInvoice($company, $customer, $usd, 'INV-000001', 1, 500000);
        $inv->subtractInvoicePayment(500000);

        $payment = Payment::create([
            'payment_date' => Carbon::now()->format('Y-m-d'),
            'payment_number' => 'PAY-000001',
            'sequence_number' => 1,
            'customer_sequence_number' => 1,
            'customer_id' => $customer->id,
            'invoice_id' => $inv->id,
            'payment_method_id' => $bankTransfer->id,
            'amount' => 500000,
            'base_amount' => 500000,
            'exchange_rate' => 1,
            'currency_id' => $usd->id,
            'company_id' => $company->id,
            'creator_id' => 1,
        ]);
        $payment->unique_hash = Hashids::connection(Payment::class)->encode($payment->id);
        $payment->save();

        $cat = ExpenseCategory::create(['name' => 'Yazilim Lisans', 'company_id' => $company->id]);

        $result['category_name'] = $cat->name;
        break;

    case 'tc-pay-037':
        // Company base currency is USD. Customer currency is EUR.
        // Invoice of 100 EUR created at exchange_rate = 1.00 (base_total = 100 USD).
        // Payment will be recorded via UI in EUR at exchange_rate = 1.10 (base_amount = 110 USD).
        $customer = Customer::create([
            'name' => 'Euro Partner GmbH',
            'email' => 'finance@europartner.de',
            'company_id' => $company->id,
            'currency_id' => $eur->id,
            'creator_id' => 1,
        ]);

        $inv = createSentInvoice($company, $customer, $eur, 'INV-EUR-001', 1, 10000, 1.0);

        $result['customer_id'] = $customer->id;
        $result['customer_name'] = $customer->name;
        $result['invoice_id'] = $inv->id;
        $result['invoice_number'] = $inv->invoice_number;
        break;
}

echo json_encode($result, JSON_PRETTY_PRINT);

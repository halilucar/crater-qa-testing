<?php
/**
 * Read live SQLite database state for Playwright System Test verification
 * Usage: php query.php <entity> [id]
 */

require __DIR__ . '/../../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Crater\Models\Customer;
use Crater\Models\Expense;
use Crater\Models\Invoice;
use Crater\Models\Payment;
use Crater\Models\User;

$entity = $argv[1] ?? '';
$id = $argv[2] ?? null;

switch ($entity) {
    case 'invoice':
        $inv = Invoice::find($id);
        echo json_encode($inv ? $inv->only(['id', 'invoice_number', 'status', 'paid_status', 'total', 'due_amount', 'base_total', 'base_due_amount', 'exchange_rate']) : null);
        break;
    case 'customer_due':
        $due = Invoice::where('customer_id', $id)->sum('due_amount');
        $baseDue = Invoice::where('customer_id', $id)->sum('base_due_amount');
        echo json_encode(['customer_id' => (int) $id, 'due_amount' => (int) $due, 'base_due_amount' => (int) $baseDue]);
        break;
    case 'latest_payment':
        $p = Payment::latest('id')->first();
        echo json_encode($p ? $p->only(['id', 'payment_number', 'amount', 'base_amount', 'exchange_rate', 'currency_id', 'invoice_id']) : null);
        break;
    case 'latest_user':
        $u = User::where('email', $id)->first();
        echo json_encode($u ? [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'roles' => $u->roles()->pluck('name')->all(),
        ] : null);
        break;
    case 'mail_log':
        $logPath = storage_path('logs/laravel.log');
        $content = file_exists($logPath) ? file_get_contents($logPath) : '';
        echo json_encode([
            'has_mail' => str_contains($content, 'Subject:') || str_contains($content, 'Message-ID:') || str_contains($content, 'SendPaymentMail'),
            'length' => strlen($content),
            'snippet' => substr($content, 0, 500),
        ]);
        break;
    case 'dashboard_totals':
        echo json_encode([
            'total_sales' => (int) Invoice::sum('base_total'),
            'total_receipts' => (int) Payment::sum('base_amount'),
            'total_expenses' => (int) Expense::sum('base_amount'),
            'total_amount_due' => (int) Invoice::sum('base_due_amount'),
            'total_due_raw' => (int) Invoice::sum('due_amount'),
        ]);
        break;
}

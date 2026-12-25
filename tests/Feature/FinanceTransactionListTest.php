<?php

use App\Actions\Expenses\RecordExpense;
use App\Actions\Payments\RecordClientDeposit;
use App\Actions\Payments\RecordClientPayment;
use App\Actions\Payments\RefundClient;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientPaymentAllocation;
use App\Models\ExpenseCategory;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Queries\Reports\FinanceTransactionListQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('refund appears as separate row next to original payment', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '150.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'finance-payment-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    $allocation = ClientPaymentAllocation::query()->firstOrFail();
    app(RefundClient::class)->handle([
        'client_id' => $client->id,
        'source' => 'payment',
        'client_payment_allocation_id' => $allocation->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'reason' => 'Partial refund',
        'refunded_at' => '2026-12-26 10:00:00',
        'request_key' => 'finance-refund-1',
    ]);

    $rows = app(FinanceTransactionListQuery::class)->transactions(null, null, '');

    expect($rows)->toHaveCount(2)
        ->and($rows->first()['type'])->toBe('refund')
        ->and($rows->first()['amount'])->toBe('50.00')
        ->and($rows->get(1)['type'])->toBe('payment')
        ->and($rows->get(1)['amount'])->toBe('150.00');
});

test('type filter narrows rows to payment only', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '150.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '150.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'finance-payment-2',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '150.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-26 09:00:00',
        'request_key' => 'finance-deposit-1',
    ]);

    $all = app(FinanceTransactionListQuery::class)->transactions(null, null, '');
    expect($all)->toHaveCount(2);

    $paymentsOnly = app(FinanceTransactionListQuery::class)->transactions(null, null, 'payment');
    expect($paymentsOnly)->toHaveCount(1)
        ->and($paymentsOnly->first()['type'])->toBe('payment');
});

test('date range filter includes only in-range transactions', function () {
    $client = Client::factory()->create();

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-20 10:00:00',
        'request_key' => 'finance-date-1',
        'allocations' => [
            ['appointment_id' => Appointment::factory()->create(['client_id' => $client->id])->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-28 09:00:00',
        'request_key' => 'finance-date-2',
    ]);

    $rows = app(FinanceTransactionListQuery::class)->transactions('2026-12-25', '2026-12-31', '');

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['type'])->toBe('credit')
        ->and($rows->first()['amount'])->toBe('50.00');
});

test('purchases and expenses appear as separate rows, not double-counted', function () {
    $category = ExpenseCategory::factory()->create();
    $supplier = Supplier::factory()->create();

    app(RecordExpense::class)->handle([
        'expense_category_id' => $category->id,
        'description' => 'Office rent',
        'amount' => '300.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-05',
        'request_key' => 'finance-expense-1',
    ]);

    Purchase::factory()->create([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-05',
        'total_cost' => '200.00',
        'currency' => 'EUR',
        'request_key' => 'finance-purchase-1',
    ]);

    $rows = app(FinanceTransactionListQuery::class)->transactions(null, null, '');

    expect($rows)->toHaveCount(2)
        ->and($rows->where('type', 'expense')->first()['amount'])->toBe('300.00')
        ->and($rows->where('type', 'purchase')->first()['amount'])->toBe('200.00');
});

test('money_in sums payments deposits tips, money_out sums refunds supplier payments purchases expenses', function () {
    $client = Client::factory()->create();
    $appointment = Appointment::factory()->create(['client_id' => $client->id, 'final_charge' => '100.00']);

    app(RecordClientPayment::class)->handle([
        'client_id' => $client->id,
        'amount' => '100.00',
        'currency' => 'EUR',
        'received_at' => '2026-12-25 10:00:00',
        'request_key' => 'finance-money-1',
        'allocations' => [
            ['appointment_id' => $appointment->id, 'kind' => 'charge', 'amount' => '100.00'],
        ],
        'credit_amount' => '0.00',
    ]);

    app(RecordClientDeposit::class)->handle([
        'client_id' => $client->id,
        'amount' => '50.00',
        'currency' => 'EUR',
        'occurred_at' => '2026-12-26 09:00:00',
        'request_key' => 'finance-money-2',
    ]);

    $category = ExpenseCategory::factory()->create();
    app(RecordExpense::class)->handle([
        'expense_category_id' => $category->id,
        'description' => 'Supplies',
        'amount' => '40.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-27',
        'request_key' => 'finance-money-3',
    ]);

    $q = app(FinanceTransactionListQuery::class);
    $rows = $q->transactions(null, null, '');

    $moneyIn = '0';
    $moneyOut = '0';
    foreach ($rows as $row) {
        if (in_array($row['type'], ['payment', 'credit'])) {
            $moneyIn = bcadd($moneyIn, (string) $row['amount'], 2);
        } else {
            $moneyOut = bcadd($moneyOut, (string) $row['amount'], 2);
        }
    }

    expect($moneyIn)->toBe('150.00')
        ->and($moneyOut)->toBe('40.00');
});

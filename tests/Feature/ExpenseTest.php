<?php

use App\Actions\Expenses\RecordExpense;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('an expense category can be created', function () {
    $category = ExpenseCategory::create([
        'name' => 'Rent',
        'position' => 1,
        'is_active' => true,
    ]);

    expect($category->fresh()->name)->toBe('Rent')
        ->and($category->is_active)->toBeTrue();
});

test('an expense rejects currencies outside the v1 currency', function () {
    $category = ExpenseCategory::factory()->create();

    expect(fn () => app(RecordExpense::class)->handle([
        'expense_category_id' => $category->id,
        'description' => 'Unsupported currency expense',
        'amount' => '50.00',
        'currency' => 'USD',
        'incurred_on' => '2026-12-25',
        'request_key' => 'expense-usd-rejected',
    ]))->toThrow(ValidationException::class);

    expect(Expense::count())->toBe(0);
});

test('expense history is paginated while count and total cover all records', function () {
    $category = ExpenseCategory::factory()->create();

    foreach (range(1, 16) as $day) {
        Expense::create([
            'expense_category_id' => $category->id,
            'description' => sprintf('Expense day %02d', $day),
            'amount' => '1.00',
            'currency' => 'EUR',
            'incurred_on' => sprintf('2026-12-%02d', $day),
            'request_key' => 'expense-page-'.$day,
        ]);
    }

    Livewire::test('pages::expenses.index')
        ->assertSee('Expense day 16')
        ->assertDontSee('Expense day 01')
        ->assertSee('€16');
});

test('an expense can be recorded with category and supplier', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Utilities']);
    $supplier = Supplier::factory()->create(['name' => 'Power Co.']);

    $expense = app(RecordExpense::class)->handle([
        'expense_category_id' => $category->id,
        'description' => 'January electricity',
        'amount' => '120.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-01',
        'payee' => 'Power Co.',
        'supplier_id' => $supplier->id,
        'note' => 'Monthly utility bill',
        'request_key' => 'expense-utilities-1',
    ]);

    expect($expense->description)->toBe('January electricity')
        ->and($expense->amount)->toBe('120.00')
        ->and($expense->currency)->toBe('EUR')
        ->and($expense->expense_category_id)->toBe($category->id)
        ->and($expense->supplier_id)->toBe($supplier->id)
        ->and($expense->note)->toBe('Monthly utility bill');

    expect(Expense::count())->toBe(1);
});

test('double submit with same request_key is idempotent', function () {
    $category = ExpenseCategory::factory()->create();

    $data = [
        'expense_category_id' => $category->id,
        'description' => 'Office supplies',
        'amount' => '45.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-02',
        'request_key' => 'expense-idempotent-1',
    ];

    $first = app(RecordExpense::class)->handle($data);
    $second = app(RecordExpense::class)->handle($data);

    expect($first->id)->toBe($second->id)
        ->and(Expense::count())->toBe(1);
});

test('expenses are separate from purchases and not double-counted', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Marketing']);
    $supplier = Supplier::factory()->create(['name' => 'Ad Agency']);

    app(RecordExpense::class)->handle([
        'expense_category_id' => $category->id,
        'description' => 'Flyers',
        'amount' => '80.00',
        'currency' => 'EUR',
        'incurred_on' => '2026-12-03',
        'request_key' => 'expense-flyers-1',
    ]);

    $purchase = Purchase::factory()->create([
        'supplier_id' => $supplier->id,
        'purchased_on' => '2026-12-03',
        'total_cost' => '200.00',
        'currency' => 'EUR',
        'request_key' => 'purchase-flyers-1',
    ]);

    expect(Expense::count())->toBe(1)
        ->and(Purchase::count())->toBe(1)
        ->and(bcadd((string) Expense::sum('amount'), (string) Purchase::sum('total_cost'), 2))->toBe('280.00');
});

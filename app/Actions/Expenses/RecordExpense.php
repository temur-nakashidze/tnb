<?php

namespace App\Actions\Expenses;

use App\DTOs\Money;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class RecordExpense
{
    public function handle(array $data): Expense
    {
        $existing = Expense::query()
            ->where('request_key', $data['request_key'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $validated = validator($data, [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'in:EUR'],
            'incurred_on' => ['required', 'date'],
            'payee' => ['nullable', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'note' => ['nullable', 'string'],
            'attachment_path' => ['nullable', 'string', 'max:500'],
            'request_key' => ['required', 'string', 'max:100', 'unique:expenses,request_key'],
        ])->validate();

        return DB::transaction(function () use ($validated): Expense {
            return Expense::create([
                'expense_category_id' => $validated['expense_category_id'],
                'description' => $validated['description'],
                'amount' => Money::of((string) $validated['amount']),
                'currency' => $validated['currency'],
                'incurred_on' => $validated['incurred_on'],
                'payee' => $validated['payee'] ?? null,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'note' => $validated['note'] ?? null,
                'attachment_path' => $validated['attachment_path'] ?? null,
                'request_key' => $validated['request_key'],
            ])->load(['expenseCategory', 'supplier']);
        });
    }
}

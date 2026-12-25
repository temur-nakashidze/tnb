<?php

namespace App\Queries\Expenses;

use App\Models\Expense;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ExpenseQuery
{
    public function expenses(): LengthAwarePaginator
    {
        return Expense::query()
            ->with(['expenseCategory', 'supplier'])
            ->latest('incurred_on')
            ->latest('id')
            ->paginate(15);
    }

    public function count(): int
    {
        return Expense::query()->count();
    }

    public function total(): string
    {
        $total = '0.00';

        foreach (Expense::query()->cursor(['amount']) as $expense) {
            $total = bcadd($total, (string) $expense->amount, 2);
        }

        return rtrim(rtrim($total, '0'), '.') ?: '0';
    }
}

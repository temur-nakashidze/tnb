<?php

namespace App\Queries\Expenses;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ExpenseQuery
{
    /** @return Collection<int, ExpenseCategory> */
    public function activeCategories(): Collection
    {
        return ExpenseCategory::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get();
    }

    /** @return Collection<int, Supplier> */
    public function activeSuppliers(): Collection
    {
        return Supplier::query()->where('is_active', true)->orderBy('name')->get();
    }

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

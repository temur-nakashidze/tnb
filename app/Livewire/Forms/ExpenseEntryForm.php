<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class ExpenseEntryForm extends Form
{
    public ?int $expense_category_id = null;

    public string $description = '';

    public string $amount = '';

    public string $currency = 'EUR';

    public string $incurred_on = '';

    public string $payee = '';

    public ?int $supplier_id = null;

    public string $note = '';

    public function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'incurred_on' => ['required', 'date'],
            'payee' => ['nullable', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'note' => ['nullable', 'string'],
        ];
    }
}

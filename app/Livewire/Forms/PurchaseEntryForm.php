<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class PurchaseEntryForm extends Form
{
    public ?int $supplier_id = null;

    public string $purchased_on = '';

    public string $invoice_ref = '';

    public string $due_on = '';

    public string $paid_now = '0';

    public string $notes = '';

    /** @var array<int, array{product_id: int|string|null, quantity: string, line_cost: string}> */
    public array $lines = [];

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchased_on' => ['required', 'date'],
            'invoice_ref' => ['nullable', 'string', 'max:255'],
            'due_on' => ['nullable', 'date', 'after_or_equal:purchased_on'],
            'paid_now' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
            'lines.*.line_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ];
    }
}

<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class SupplierPaymentForm extends Form
{
    public string $amount = '0';

    public string $paid_on = '';

    public string $note = '';

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'paid_on' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ];
    }
}

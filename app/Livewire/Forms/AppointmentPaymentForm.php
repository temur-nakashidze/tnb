<?php

namespace App\Livewire\Forms;

use App\DTOs\Money;
use Livewire\Form;

class AppointmentPaymentForm extends Form
{
    public string $amount = '';

    public string $received_at = '';

    public string $note = '';

    public string $request_key = '';

    public string $charge_amount = '';

    public string $tip_amount = '';

    public string $credit_amount = '';

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'received_at' => ['required', 'date'],
            'request_key' => ['required', 'string', 'max:100', 'unique:client_payments,request_key'],
            'charge_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'tip_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'credit_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function updatedAmount(): void
    {
        if ($this->amount === '') {
            $this->charge_amount = '';
            $this->tip_amount = '0';
            $this->credit_amount = '0';

            return;
        }

        $this->charge_amount = $this->amount;
        $this->tip_amount = '0';
        $this->credit_amount = '0';
    }

    public function updatedChargeAmount(): void
    {
        $this->recalculateSplit();
    }

    public function updatedTipAmount(): void
    {
        $this->recalculateSplit();
    }

    private function recalculateSplit(): void
    {
        $total = Money::of($this->amount !== '' ? $this->amount : '0');
        $charge = Money::of($this->charge_amount !== '' ? $this->charge_amount : '0');
        $tip = Money::of($this->tip_amount !== '' ? $this->tip_amount : '0');
        $credit = $total->subtract($charge->add($tip));

        $this->credit_amount = $credit->isNegative() ? '0.00' : $credit->amount();
    }
}

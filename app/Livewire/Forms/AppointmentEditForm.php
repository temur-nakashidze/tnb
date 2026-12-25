<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class AppointmentEditForm extends Form
{
    public string $starts_at = '';

    public string $ends_at = '';

    public string $final_charge = '';

    public string $currency = 'EUR';

    public string $status = 'scheduled';

    public string $notes = '';

    /** @var array<int, array{id: int|string, agreed_price: string|null, position: int|string|null}> */
    public array $services = [];

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'final_charge' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['required', 'string', 'in:scheduled,completed,cancelled,no_show'],
            'notes' => ['nullable', 'string'],
            'services' => ['nullable', 'array'],
            'services.*.id' => ['required', 'integer', 'exists:appointment_services,id'],
            'services.*.agreed_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'services.*.position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}

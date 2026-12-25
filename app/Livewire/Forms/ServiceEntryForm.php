<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class ServiceEntryForm extends Form
{
    public ?int $service_category_id = null;

    public string $name = '';

    public string $description = '';

    public string $default_price = '0';

    public string $default_duration_min = '30';

    public bool $is_active = true;

    public string $internal_notes = '';

    /** @var array<int, array{product_id: int|string|null, default_quantity: string}> */
    public array $materials = [];

    public function rules(): array
    {
        return [
            'service_category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'default_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'default_duration_min' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'internal_notes' => ['nullable', 'string'],
            'materials' => ['present', 'array'],
            'materials.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'materials.*.default_quantity' => ['required', 'numeric', 'decimal:0,3', 'min:0.001'],
        ];
    }
}

<?php

namespace App\Livewire\Forms;

use Livewire\Form;

class ProductEntryForm extends Form
{
    public ?int $product_category_id = null;

    public string $name = '';

    public string $description = '';

    public string $unit = 'pcs';

    public string $custom_unit = '';

    public string $min_stock = '0';

    public bool $is_active = true;

    public string $notes = '';

    public function rules(): array
    {
        return [
            'product_category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'unit' => ['required', 'in:pcs,ml,g,U,box,vial,custom'],
            'custom_unit' => ['required_if:unit,custom', 'nullable', 'string', 'max:50'],
            'min_stock' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

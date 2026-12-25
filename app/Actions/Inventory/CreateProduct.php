<?php

namespace App\Actions\Inventory;

use App\Models\Product;

class CreateProduct
{
    public function handle(array $data): Product
    {
        $validated = validator($data, Product::rules())->validate();

        if ($validated['unit'] !== 'custom') {
            $validated['custom_unit'] = null;
        }

        return Product::create($validated);
    }
}

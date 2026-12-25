<?php

namespace App\Actions\Inventory;

use App\Models\Product;

class UpdateProduct
{
    public function handle(Product $product, array $data): Product
    {
        $validated = validator($data, Product::rules($product->id))->validate();

        if ($validated['unit'] !== 'custom') {
            $validated['custom_unit'] = null;
        }

        $product->update($validated);

        return $product->fresh();
    }
}

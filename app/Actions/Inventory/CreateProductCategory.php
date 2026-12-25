<?php

namespace App\Actions\Inventory;

use App\Models\ProductCategory;

class CreateProductCategory
{
    public function handle(array $data): ProductCategory
    {
        $validated = validator($data, ProductCategory::rules())->validate();

        return ProductCategory::create($validated);
    }
}

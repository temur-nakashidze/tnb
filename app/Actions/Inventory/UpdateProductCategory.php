<?php

namespace App\Actions\Inventory;

use App\Models\ProductCategory;

class UpdateProductCategory
{
    public function handle(ProductCategory $category, array $data): ProductCategory
    {
        $validated = validator($data, ProductCategory::rules($category->id))->validate();
        $category->update($validated);

        return $category->fresh();
    }
}

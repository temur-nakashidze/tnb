<?php

namespace App\Actions\Inventory;

use App\Models\ProductCategory;

class DeleteProductCategory
{
    public function handle(ProductCategory $category): void
    {
        $category->delete();
    }
}

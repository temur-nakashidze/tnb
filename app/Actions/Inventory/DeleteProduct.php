<?php

namespace App\Actions\Inventory;

use App\Models\Product;

class DeleteProduct
{
    public function handle(Product $product): void
    {
        $product->delete();
    }
}

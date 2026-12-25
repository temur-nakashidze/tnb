<?php

namespace App\Actions\Purchases;

use App\Models\Supplier;

class DeleteSupplier
{
    public function handle(Supplier $supplier): void
    {
        $supplier->delete();
    }
}

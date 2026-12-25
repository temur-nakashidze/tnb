<?php

namespace App\Actions\Purchases;

use App\Models\Supplier;

class UpdateSupplier
{
    public function handle(Supplier $supplier, array $data): Supplier
    {
        $validated = validator($data, Supplier::rules($supplier->id))->validate();
        $supplier->update($validated);

        return $supplier->fresh();
    }
}

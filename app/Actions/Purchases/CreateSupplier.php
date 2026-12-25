<?php

namespace App\Actions\Purchases;

use App\Models\Supplier;

class CreateSupplier
{
    public function handle(array $data): Supplier
    {
        $validated = validator($data, Supplier::rules())->validate();

        return Supplier::create($validated);
    }
}

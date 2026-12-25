<?php

namespace App\Queries\Purchases;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;

class SupplierQuery
{
    public function getAll(?string $search = null): Collection
    {
        $query = Supplier::query()->orderBy('name');

        if ($search !== null && $search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('contact_person', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query->get();
    }
}

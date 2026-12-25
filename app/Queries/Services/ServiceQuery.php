<?php

namespace App\Queries\Services;

use App\Models\Service;
use App\Models\Product;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Collection;

class ServiceQuery
{
    public function getPaginated(
        ?string $search,
        string $status,
        ?int $categoryId,
    ): Collection {
        $query = Service::query()->with('category')->orderBy('name');

        if ($search !== null) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($categoryId !== null) {
            $query->where('service_category_id', $categoryId);
        }

        return $query->get();
    }

    /** @return Collection<int, ServiceCategory> */
    public function categories(): Collection
    {
        return ServiceCategory::query()->orderBy('position')->orderBy('name')->get();
    }

    /** @return Collection<int, Product> */
    public function activeProducts(): Collection
    {
        return Product::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function find(int $serviceId): Service
    {
        return Service::query()->findOrFail($serviceId);
    }

    public function findWithMaterials(int $serviceId): Service
    {
        return Service::query()->with('materials.product')->findOrFail($serviceId);
    }

    public function findCategory(int $categoryId): ServiceCategory
    {
        return ServiceCategory::query()->findOrFail($categoryId);
    }
}

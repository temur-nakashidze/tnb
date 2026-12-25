<?php

namespace App\Actions\Services;

use App\Models\ServiceCategory;

class UpdateServiceCategory
{
    public function handle(ServiceCategory $category, array $data): ServiceCategory
    {
        $validated = validator($data, ServiceCategory::rules($category->id))->validate();
        $category->update($validated);

        return $category->fresh();
    }
}

<?php

namespace App\Actions\Services;

use App\Models\ServiceCategory;

class CreateServiceCategory
{
    public function handle(array $data): ServiceCategory
    {
        $validated = validator($data, ServiceCategory::rules())->validate();

        return ServiceCategory::create($validated);
    }
}

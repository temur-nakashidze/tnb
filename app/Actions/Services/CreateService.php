<?php

namespace App\Actions\Services;

use App\Models\Service;

class CreateService
{
    public function handle(array $data): Service
    {
        $validated = validator($data, Service::rules())->validate();
        $validated['currency'] = 'EUR';

        return Service::create($validated);
    }
}

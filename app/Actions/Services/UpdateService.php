<?php

namespace App\Actions\Services;

use App\Models\Service;

class UpdateService
{
    public function handle(Service $service, array $data): Service
    {
        $validated = validator($data, Service::rules($service->id))->validate();
        $validated['currency'] = 'EUR';
        $service->update($validated);

        return $service->fresh();
    }
}

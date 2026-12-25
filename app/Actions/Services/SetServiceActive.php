<?php

namespace App\Actions\Services;

use App\Models\Service;

class SetServiceActive
{
    public function handle(Service $service, bool $active): Service
    {
        $service->is_active = $active;
        $service->save();

        return $service->fresh();
    }
}

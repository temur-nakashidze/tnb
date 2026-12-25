<?php

namespace App\Queries\Clients;

use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ClientQuery
{
    public function __construct(
        private readonly int $perPage = 25,
    ) {}

    public function getPaginated(?string $search = null, ?string $status = null, ?bool $withDebtOnly = null): LengthAwarePaginator
    {
        $query = Client::query()
            ->orderBy('name');

        if ($search) {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'all') {
            // Status filtering can be added later when client status field exists
        }

        if ($withDebtOnly) {
            // Debt filtering will be implemented when finance stage exists
        }

        return $query->paginate($this->perPage);
    }

    public function getAll(): iterable
    {
        return Client::query()
            ->orderBy('name')
            ->get();
    }
}

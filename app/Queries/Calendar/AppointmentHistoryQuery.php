<?php

namespace App\Queries\Calendar;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AppointmentHistoryQuery
{
    /** @return Collection<int, Appointment> */
    public function cancelledOrNoShow(string $status, string $search): Collection
    {
        return Appointment::query()
            ->with('client')
            ->whereIn('status', $status === 'cancelled' ? ['cancelled'] : ['no_show'])
            ->when($search !== '', fn (Builder $query): Builder => $query->whereHas(
                'client',
                fn (Builder $clientQuery): Builder => $clientQuery->where('name', 'like', '%'.$search.'%'),
            ))
            ->orderByDesc('cancelled_at')
            ->orderByDesc('id')
            ->get();
    }
}

<?php

namespace App\Queries\Calendar;

use App\Models\Appointment;
use Carbon\Carbon;

class CalendarQuery
{
    public function events(?string $start, ?string $end, string $statusFilter = 'all'): array
    {
        $query = Appointment::query()
            ->with('client')
            ->whereNot('status', 'cancelled');

        if ($start !== null) {
            $query->where('starts_at', '>=', Carbon::parse($start)->startOfDay());
        }

        if ($end !== null) {
            $query->where('starts_at', '<=', Carbon::parse($end)->endOfDay());
        }

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        return $query->orderBy('starts_at')->get()->map(fn (Appointment $a): array => [
            'id' => $a->id,
            'title' => $a->client->name,
            'start' => $a->starts_at->toISOString(),
            'end' => $a->ends_at->toISOString(),
            'allDay' => false,
            'backgroundColor' => $this->colorForStatus($a->status),
            'borderColor' => $this->colorForStatus($a->status),
            'extendedProps' => [
                'status' => $a->status,
                'client' => $a->client->name,
                'phone' => $a->client->phone,
                'final_charge' => $a->final_charge->amount(),
                'currency' => $a->currency,
                'url' => route('appointments.show', $a->id),
            ],
        ])->all();
    }

    private function colorForStatus(string $status): string
    {
        return match ($status) {
            'scheduled' => '#3b82f6',
            'completed' => '#10b981',
            'no_show' => '#f59e0b',
            default => '#6b7280',
        };
    }
}

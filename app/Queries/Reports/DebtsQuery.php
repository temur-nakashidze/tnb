<?php

namespace App\Queries\Reports;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ClientPaymentAllocation;
use Illuminate\Database\Eloquent\Collection;

class DebtsQuery
{
    public function appointmentDebt(Appointment $appointment): array
    {
        $appointment->loadMissing(['allocations.refunds', 'creditMovements']);
        $allocations = $appointment->allocations->where('kind', 'charge');

        $chargeAllocations = '0.00';
        $refunded = '0.00';
        foreach ($allocations as $allocation) {
            $chargeAllocations = bcadd($chargeAllocations, (string) $allocation->amount, 2);

            foreach ($allocation->refunds as $refund) {
                $refunded = bcadd($refunded, (string) $refund->amount, 2);
            }
        }

        $creditMovements = $appointment->creditMovements->where('type', 'applied');
        $creditApplied = '0.00';
        foreach ($creditMovements as $movement) {
            $creditApplied = bcadd($creditApplied, (string) $movement->amount, 2);
        }
        $creditApplied = ltrim($creditApplied, '-');

        $settled = bcadd(bcsub($chargeAllocations, $refunded, 2), $creditApplied, 2);
        $debt = bcsub((string) $appointment->final_charge, $settled, 2);
        if (bccomp($debt, '0', 2) < 0) {
            $debt = '0.00';
        }

        return [
            'charge' => $appointment->final_charge,
            'paid' => $chargeAllocations,
            'refunded' => $refunded,
            'credit_applied' => bcadd($creditApplied, '0', 2),
            'debt' => $debt,
        ];
    }

    public function clientDebt(int $clientId): string
    {
        $debt = '0.00';
        foreach (Appointment::query()
            ->where('client_id', $clientId)
            ->with(['allocations.refunds', 'creditMovements'])
            ->get() as $appointment) {
            $debt = bcadd($debt, $this->appointmentDebt($appointment)['debt'], 2);
        }

        return $debt;
    }

    /** @param  Collection<int, Appointment>  $appointments */
    public function totalAppointmentDebt(Collection $appointments): string
    {
        $debt = '0.00';

        foreach ($appointments as $appointment) {
            $debt = bcadd($debt, $this->appointmentDebt($appointment)['debt'], 2);
        }

        return $debt;
    }

    /** @return array<int, array{id: int, name: string, phone: ?string, balance: string, tips: string}> */
    public function clientSummaries(?string $search = null): array
    {
        $query = Client::query()->with('creditMovements')->orderBy('name');

        if ($search !== null && $search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $clients = $query->get();
        $clientIds = $clients->modelKeys();
        $tipsByClient = array_fill_keys($clientIds, '0.00');

        if ($clientIds !== []) {
            $tipAllocations = ClientPaymentAllocation::query()
                ->where('kind', 'tip')
                ->whereHas('payment', fn ($query) => $query->whereIn('client_id', $clientIds))
                ->with('payment:id,client_id')
                ->get(['id', 'client_payment_id', 'amount']);

            foreach ($tipAllocations as $allocation) {
                $clientId = $allocation->payment->client_id;
                $tipsByClient[$clientId] = bcadd($tipsByClient[$clientId], (string) $allocation->amount, 2);
            }
        }

        return $clients->map(function (Client $client) use ($tipsByClient): array {
            $balance = '0.00';

            foreach ($client->creditMovements as $movement) {
                $balance = bcadd($balance, (string) $movement->amount, 2);
            }

            return [
                'id' => $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'balance' => $balance,
                'tips' => $tipsByClient[$client->id] ?? '0.00',
            ];
        })->all();
    }

    /** @return Collection<int, Appointment> */
    public function appointmentsForClient(int $clientId): Collection
    {
        return Appointment::query()
            ->where('client_id', $clientId)
            ->whereNot('status', 'cancelled')
            ->orderByDesc('starts_at')
            ->get();
    }

    public function clientReceivables(?string $search = null): Collection
    {
        $query = Client::query()->with([
            'creditMovements',
            'appointments.allocations.refunds',
            'appointments.creditMovements',
        ])->orderBy('name');

        if ($search !== null) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $rows = new Collection;
        $today = now();

        foreach ($query->get() as $client) {
            foreach ($client->appointments as $appointment) {
                $details = $this->appointmentDebt($appointment);
                if (bccomp($details['debt'], '0', 2) <= 0) {
                    continue;
                }

                $startedAt = $appointment->starts_at;
                $ageDays = abs((int) $today->diffInDays($startedAt));
                $overdue = $ageDays > 14;

                $rows->push([
                    'client_id' => $client->id,
                    'client_name' => $client->name,
                    'appointment_id' => $appointment->id,
                    'appointment_starts_at' => $startedAt,
                    'charge' => $details['charge'],
                    'paid' => $details['paid'],
                    'owed' => $details['debt'],
                    'age_days' => $ageDays,
                    'overdue' => $overdue,
                    'credit' => bcadd((string) $client->creditMovements()->sum('amount'), '0', 2),
                ]);
            }
        }

        return $rows;
    }
}

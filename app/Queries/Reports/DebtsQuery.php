<?php

namespace App\Queries\Reports;

use App\DTOs\Money;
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

        $chargeAllocations = Money::zero();
        $refunded = Money::zero();
        foreach ($allocations as $allocation) {
            $chargeAllocations = $chargeAllocations->add($allocation->amount);

            foreach ($allocation->refunds as $refund) {
                $refunded = $refunded->add($refund->amount);
            }
        }

        $creditMovements = $appointment->creditMovements->where('type', 'applied');
        $creditApplied = Money::zero();
        foreach ($creditMovements as $movement) {
            $creditApplied = $creditApplied->add($movement->amount->abs());
        }

        $settled = $chargeAllocations->subtract($refunded)->add($creditApplied);
        $debt = $appointment->final_charge->subtract($settled);
        if ($debt->isNegative()) {
            $debt = Money::zero();
        }

        return [
            'charge' => $appointment->final_charge->amount(),
            'paid' => $chargeAllocations->amount(),
            'refunded' => $refunded->amount(),
            'credit_applied' => $creditApplied->amount(),
            'debt' => $debt->amount(),
        ];
    }

    public function clientDebt(int $clientId): string
    {
        $debt = Money::zero();
        foreach (Appointment::query()
            ->where('client_id', $clientId)
            ->with(['allocations.refunds', 'creditMovements'])
            ->get() as $appointment) {
            $debt = $debt->add(Money::of($this->appointmentDebt($appointment)['debt']));
        }

        return $debt->amount();
    }

    /** @param  Collection<int, Appointment>  $appointments */
    public function totalAppointmentDebt(Collection $appointments): string
    {
        $debt = Money::zero();

        foreach ($appointments as $appointment) {
            $debt = $debt->add(Money::of($this->appointmentDebt($appointment)['debt']));
        }

        return $debt->amount();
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
        $tipsByClient = array_fill_keys($clientIds, Money::zero());

        if ($clientIds !== []) {
            $tipAllocations = ClientPaymentAllocation::query()
                ->where('kind', 'tip')
                ->whereHas('payment', fn ($query) => $query->whereIn('client_id', $clientIds))
                ->with('payment:id,client_id')
                ->get(['id', 'client_payment_id', 'amount']);

            foreach ($tipAllocations as $allocation) {
                $clientId = $allocation->payment->client_id;
                $tipsByClient[$clientId] = $tipsByClient[$clientId]->add($allocation->amount);
            }
        }

        return $clients->map(function (Client $client) use ($tipsByClient): array {
            $balance = Money::zero();

            foreach ($client->creditMovements as $movement) {
                $balance = $balance->add($movement->amount);
            }

            return [
                'id' => $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'balance' => $balance->amount(),
                'tips' => ($tipsByClient[$client->id] ?? Money::zero())->amount(),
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
                if (! Money::of($details['debt'])->isPositive()) {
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
                    'credit' => Money::fromMinorUnits((int) $client->creditMovements()->sum('amount'))->amount(),
                ]);
            }
        }

        return $rows;
    }
}

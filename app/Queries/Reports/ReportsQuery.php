<?php

namespace App\Queries\Reports;

use App\DTOs\Money;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Client;
use App\Models\ClientPaymentAllocation;
use App\Models\Expense;
use App\Models\Refund;
use App\Support\LocalTime;
use Carbon\Carbon;

class ReportsQuery
{
    /**
     * @return array{
     *   service_charges: string,
     *   tips: string,
     *   revenue_combined: string,
     *   expenses: string,
     *   net_income: string,
     *   period_label: string
     * }
     */
    public function revenueByPeriod(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();
        $start = $dateFrom !== null ? Carbon::parse($dateFrom, $timezone)->startOfDay() : null;
        $end = $dateTo !== null ? Carbon::parse($dateTo, $timezone)->endOfDay() : null;

        $query = ClientPaymentAllocation::query()
            ->join('appointments', 'client_payment_allocations.appointment_id', '=', 'appointments.id')
            ->join('client_payments', 'client_payment_allocations.client_payment_id', '=', 'client_payments.id');

        if ($start) {
            $query->where('appointments.starts_at', '>=', $start);
        }
        if ($end) {
            $query->where('appointments.starts_at', '<=', $end);
        }

        $allocations = $query->get(['client_payment_allocations.*']);

        $serviceCharges = Money::zero();
        $tips = Money::zero();
        foreach ($allocations as $allocation) {
            if ($allocation->kind === 'charge') {
                $serviceCharges = $serviceCharges->add($allocation->amount);
            } elseif ($allocation->kind === 'tip') {
                $tips = $tips->add($allocation->amount);
            }
        }

        $revenueCombined = $serviceCharges->add($tips);
        $expenses = $this->expensesForPeriod($start, $end);
        $netIncome = $revenueCombined->subtract($expenses);

        return [
            'service_charges' => $serviceCharges->amount(),
            'tips' => $tips->amount(),
            'revenue_combined' => $revenueCombined->amount(),
            'expenses' => $expenses->amount(),
            'net_income' => $netIncome->amount(),
            'period_label' => $this->periodLabel($start, $end),
        ];
    }

    /**
     * @return array<int,array>
     */
    public function revenueByService(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();
        $query = ClientPaymentAllocation::query()
            ->join('appointments', 'client_payment_allocations.appointment_id', '=', 'appointments.id')
            ->join('appointment_services', function ($join) {
                $join->on('client_payment_allocations.appointment_id', '=', 'appointment_services.appointment_id');
            })
            ->where('client_payment_allocations.kind', 'charge')
            ->select('appointment_services.name_snapshot', 'client_payment_allocations.amount');

        if ($dateFrom) {
            $query->where('appointments.starts_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('appointments.starts_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $byService = [];
        foreach ($query->get() as $row) {
            $name = $row->name_snapshot;
            if (! isset($byService[$name])) {
                $byService[$name] = [
                    'name' => $name,
                    'amount' => Money::zero(),
                ];
            }
            $byService[$name]['amount'] = $byService[$name]['amount']->add($row->amount);
        }

        uasort($byService, fn (array $a, array $b) => $b['amount']->compareTo($a['amount']));

        foreach ($byService as &$row) {
            $row['amount'] = $row['amount']->amount();
        }
        unset($row);

        return array_values($byService);
    }

    /**
     * @return array<int,array>
     */
    public function revenueByCategory(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();
        $query = ClientPaymentAllocation::query()
            ->join('appointments', 'client_payment_allocations.appointment_id', '=', 'appointments.id')
            ->join('appointment_services', 'client_payment_allocations.appointment_id', '=', 'appointment_services.appointment_id')
            ->join('services', 'appointment_services.service_id', '=', 'services.id')
            ->join('service_categories', 'services.service_category_id', '=', 'service_categories.id')
            ->where('client_payment_allocations.kind', 'charge');

        if ($dateFrom) {
            $query->where('appointments.starts_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('appointments.starts_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $byCategory = [];
        foreach ($query->get() as $row) {
            $name = $row->name ?? 'Uncategorized';
            if (! isset($byCategory[$name])) {
                $byCategory[$name] = Money::zero();
            }
            $byCategory[$name] = $byCategory[$name]->add($row->amount);
        }

        uasort($byCategory, fn (Money $a, Money $b) => $b->compareTo($a));

        return array_map(fn (Money $amount, string $name): array => [
            'category' => $name,
            'amount' => $amount->amount(),
        ], $byCategory, array_keys($byCategory));
    }

    /**
     * @return array{count: int, by_status: array}
     */
    public function completedServices(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();
        $query = AppointmentService::query()
            ->whereNotNull('completed_at');

        if ($dateFrom) {
            $query->where('completed_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('completed_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $count = $query->count();
        $byStatus = [];
        foreach (['scheduled', 'completed', 'cancelled', 'no_show'] as $status) {
            $byStatus[$status] = Appointment::query()
                ->where('status', $status)
                ->when($dateFrom, fn ($q) => $q->where('starts_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay()))
                ->when($dateTo, fn ($q) => $q->where('starts_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay()))
                ->count();
        }

        return ['count' => $count, 'by_status' => $byStatus];
    }

    /**
     * @return array<int,array>
     */
    public function clientDebts(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $debtQuery = app(DebtsQuery::class);
        $rows = [];

        $query = Client::query()->with(['appointments.allocations.refunds', 'appointments.creditMovements']);
        foreach ($query->get() as $client) {
            $debt = Money::zero();
            foreach ($client->appointments as $appointment) {
                $appointmentDebt = $debtQuery->appointmentDebt($appointment);
                if ($dateFrom || $dateTo) {
                    $startsAt = $appointment->starts_at;
                    if ($dateFrom && $startsAt < Carbon::parse($dateFrom, LocalTime::timezone())->startOfDay()) {
                        continue;
                    }
                    if ($dateTo && $startsAt > Carbon::parse($dateTo, LocalTime::timezone())->endOfDay()) {
                        continue;
                    }
                }
                $appointmentMoneyDebt = Money::of($appointmentDebt['debt']);
                if ($appointmentMoneyDebt->isPositive()) {
                    $debt = $debt->add($appointmentMoneyDebt);
                }
            }

            if ($debt->isPositive()) {
                $rows[] = [
                    'client_id' => $client->id,
                    'name' => $client->name,
                    'phone' => $client->phone,
                    'debt' => $debt->amount(),
                ];
            }
        }

        uasort($rows, fn (array $a, array $b) => Money::of($b['debt'])->compareTo(Money::of($a['debt'])));

        return array_values($rows);
    }

    public function clientCreditBalances(): array
    {
        $rows = [];
        foreach (Client::query()->with('creditMovements')->get() as $client) {
            $balance = $client->creditMovements->reduce(
                fn (Money $carry, $movement): Money => $carry->add($movement->amount),
                Money::zero(),
            );
            if ($balance->isPositive()) {
                $rows[] = [
                    'client_id' => $client->id,
                    'name' => $client->name,
                    'balance' => $balance->amount(),
                ];
            }
        }

        uasort($rows, fn (array $a, array $b) => Money::of($b['balance'])->compareTo(Money::of($a['balance'])));

        return array_values($rows);
    }

    /**
     * @return array{charge: string, tip: string, refund: string}
     */
    public function totals(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $timezone = LocalTime::timezone();
        $query = ClientPaymentAllocation::query()
            ->join('appointments', 'client_payment_allocations.appointment_id', '=', 'appointments.id');

        if ($dateFrom) {
            $query->where('appointments.starts_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $query->where('appointments.starts_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }

        $charge = Money::zero();
        $tip = Money::zero();
        foreach ($query->get() as $row) {
            $amount = $row->amount;
            if ($row->kind === 'charge') {
                $charge = $charge->add($amount);
            } elseif ($row->kind === 'tip') {
                $tip = $tip->add($amount);
            }
        }

        $refundQuery = Refund::query();
        if ($dateFrom) {
            $refundQuery->where('refunded_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $refundQuery->where('refunded_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }
        $refund = Money::fromMinorUnits((int) $refundQuery->sum('amount'))->amount();

        return [
            'charge' => $charge->amount(),
            'tip' => $tip->amount(),
            'refund' => $refund,
        ];
    }

    private function expensesForPeriod(?Carbon $start, ?Carbon $end): Money
    {
        $query = Expense::query();
        if ($start) {
            $query->whereDate('incurred_on', '>=', $start->format('Y-m-d'));
        }
        if ($end) {
            $query->whereDate('incurred_on', '<=', $end->format('Y-m-d'));
        }

        $total = Money::zero();
        foreach ($query->get() as $expense) {
            $total = $total->add($expense->amount);
        }

        return $total;
    }

    private function periodLabel(?Carbon $start, ?Carbon $end): string
    {
        if ($start === null && $end === null) {
            return __('reports.all_time');
        }
        if ($start && $end && $start->format('Y-m-d') === $end->format('Y-m-d')) {
            return $start->format('d M Y');
        }
        $parts = [];
        if ($start) {
            $parts[] = $start->format('d M Y');
        }
        if ($end) {
            $parts[] = $end->format('d M Y');
        }

        return implode(' – ', $parts);
    }
}

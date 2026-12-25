<?php

namespace App\Queries\Reports;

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

        $serviceCharges = '0.00';
        $tips = '0.00';
        foreach ($allocations as $allocation) {
            $amount = bcadd((string) $allocation->amount, '0', 2);
            if ($allocation->kind === 'charge') {
                $serviceCharges = bcadd($serviceCharges, $amount, 2);
            } elseif ($allocation->kind === 'tip') {
                $tips = bcadd($tips, $amount, 2);
            }
        }

        $revenueCombined = bcadd($serviceCharges, $tips, 2);
        $expenses = $this->expensesForPeriod($start, $end);
        $netIncome = bcsub(bcadd($serviceCharges, $tips, 2), $expenses, 2);

        return [
            'service_charges' => bcadd($serviceCharges, '0', 2),
            'tips' => bcadd($tips, '0', 2),
            'revenue_combined' => bcadd($revenueCombined, '0', 2),
            'expenses' => bcadd($expenses, '0', 2),
            'net_income' => bcadd($netIncome, '0', 2),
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
                    'amount' => '0.00',
                ];
            }
            $byService[$name]['amount'] = bcadd($byService[$name]['amount'], bcadd((string) $row->amount, '0', 2), 2);
        }

        uasort($byService, fn (array $a, array $b) => bccomp($b['amount'], $a['amount'], 2));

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
                $byCategory[$name] = '0.00';
            }
            $byCategory[$name] = bcadd($byCategory[$name], bcadd((string) $row->amount, '0', 2), 2);
        }

        uasort($byCategory, fn (string $a, string $b) => bccomp($b, $a, 2));

        return array_map(fn (string $amount, string $name): array => [
            'category' => $name,
            'amount' => $amount,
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
            $debt = '0.00';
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
                if (bccomp($appointmentDebt['debt'], '0', 2) > 0) {
                    $debt = bcadd($debt, $appointmentDebt['debt'], 2);
                }
            }

            if (bccomp($debt, '0', 2) > 0) {
                $rows[] = [
                    'client_id' => $client->id,
                    'name' => $client->name,
                    'phone' => $client->phone,
                    'debt' => bcadd($debt, '0', 2),
                ];
            }
        }

        uasort($rows, fn (array $a, array $b) => bccomp($b['debt'], $a['debt'], 2));

        return array_values($rows);
    }

    public function clientCreditBalances(): array
    {
        $rows = [];
        foreach (Client::query()->with('creditMovements')->get() as $client) {
            $balance = $client->creditMovements->reduce(fn (string $carry, $m): string => bcadd($carry, bcadd((string) $m->amount, '0', 2), 2), '0.00');
            if (bccomp($balance, '0', 2) > 0) {
                $rows[] = [
                    'client_id' => $client->id,
                    'name' => $client->name,
                    'balance' => bcadd($balance, '0', 2),
                ];
            }
        }

        uasort($rows, fn (array $a, array $b) => bccomp($b['balance'], $a['balance'], 2));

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

        $charge = '0.00';
        $tip = '0.00';
        foreach ($query->get() as $row) {
            $amount = bcadd((string) $row->amount, '0', 2);
            if ($row->kind === 'charge') {
                $charge = bcadd($charge, $amount, 2);
            } elseif ($row->kind === 'tip') {
                $tip = bcadd($tip, $amount, 2);
            }
        }

        $refundQuery = Refund::query();
        if ($dateFrom) {
            $refundQuery->where('refunded_at', '>=', Carbon::parse($dateFrom, $timezone)->startOfDay());
        }
        if ($dateTo) {
            $refundQuery->where('refunded_at', '<=', Carbon::parse($dateTo, $timezone)->endOfDay());
        }
        $refund = $refundQuery->sum('amount');

        return [
            'charge' => bcadd($charge, '0', 2),
            'tip' => bcadd($tip, '0', 2),
            'refund' => bcadd((string) $refund, '0', 2),
        ];
    }

    private function expensesForPeriod(?Carbon $start, ?Carbon $end): string
    {
        $query = Expense::query();
        if ($start) {
            $query->whereDate('incurred_on', '>=', $start->format('Y-m-d'));
        }
        if ($end) {
            $query->whereDate('incurred_on', '<=', $end->format('Y-m-d'));
        }

        $total = '0.00';
        foreach ($query->get() as $expense) {
            $total = bcadd($total, bcadd((string) $expense->amount, '0', 2), 2);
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

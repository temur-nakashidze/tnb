<?php

namespace App\Queries\Reports;

use App\DTOs\Money;
use App\Models\Client;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ClientFinancialHistoryQuery
{
    public function history(int $clientId): Collection
    {
        $client = Client::query()->with([
            'creditMovements',
            'appointments.allocations.payment',
        ])->findOrFail($clientId);

        $rows = new Collection;

        // Payment allocations (charge + tip)
        foreach ($client->appointments as $appointment) {
            foreach ($appointment->allocations as $allocation) {
                $refunded = Money::fromMinorUnits((int) $allocation->refunds()->sum('amount'));
                $net = $allocation->amount->subtract($refunded);
                if (! $net->isPositive()) {
                    continue;
                }

                $rows->push([
                    'date' => Carbon::parse($allocation->payment->received_at),
                    'kind' => $allocation->kind,
                    'type' => 'payment',
                    'amount' => $net->amount(),
                    'currency' => $appointment->currency,
                    'label' => $allocation->payment->note ? $allocation->payment->note : __("payments.{$allocation->kind}"),
                    'reference' => $appointment->starts_at->format('d M Y H:i'),
                    'url' => route('appointments.show', $appointment),
                ]);
            }
        }

        // Credit movements (deposit shown; 'applied' is reflected in payment rows via debt calc)
        foreach ($client->creditMovements as $movement) {
            if ($movement->type === 'applied') {
                continue;
            }
            $rows->push([
                'date' => Carbon::parse($movement->occurred_at),
                'kind' => $movement->type,
                'type' => 'credit',
                'amount' => $movement->amount->amount(),
                'currency' => 'EUR',
                'label' => $movement->note ?: __("credits.{$movement->type}"),
                'reference' => $movement->appointment_id
                    ? route('appointments.show', $movement->appointment_id)
                    : null,
                'url' => $movement->refund_id ? route('appointments.show', null) : null,
            ]);
        }

        // Refunds
        foreach ($client->refunds as $refund) {
            $rows->push([
                'date' => Carbon::parse($refund->refunded_at),
                'kind' => $refund->source,
                'type' => 'refund',
                'amount' => $refund->amount->negate()->amount(),
                'currency' => $refund->currency,
                'label' => $refund->reason ?: __('refunds.refund'),
                'reference' => null,
                'url' => null,
            ]);
        }

        return $rows->sortByDesc('date')->values();
    }
}

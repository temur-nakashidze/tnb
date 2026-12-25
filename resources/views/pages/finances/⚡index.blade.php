<?php

use App\Models\ClientPayment;
use App\Models\Expense;
use App\Models\Refund;
use App\Models\SupplierPayment;
use App\Models\Purchase;
use App\Queries\Reports\FinanceTransactionListQuery;
use Carbon\Carbon;
use Livewire\Component;

new class extends Component
{
    public string $tab = 'overview';

    public string $typeFilter = '';
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public array $transactions = [];
    public array $types = [
        '' => 'All types',
        'payment' => 'Client payment',
        'deposit' => 'Client deposit',
        'tip' => 'Tip',
        'refund' => 'Refund',
        'supplier_payment' => 'Supplier payment',
        'purchase' => 'Purchase',
        'expense' => 'Expense',
    ];

    public function mount(): void
    {
        $this->dateFrom = null;
        $this->dateTo = null;
        $this->typeFilter = '';
        $this->loadTransactions();
    }

    public function updatedTypeFilter(): void
    {
        $this->loadTransactions();
    }

    public function updatedDateFrom(): void
    {
        $this->loadTransactions();
    }

    public function updatedDateTo(): void
    {
        $this->loadTransactions();
    }

    public function loadTransactions(): void
    {
        $this->transactions = app(FinanceTransactionListQuery::class)->transactions(
            $this->dateFrom,
            $this->dateTo,
            $this->typeFilter,
        )->all();
    }

    public function moneyIn(): string
    {
        $total = '0';
        foreach ($this->transactions as $t) {
            if (in_array($t['type'], ['payment', 'credit'])) {
                $total = bcadd($total, (string) $t['amount'], 2);
            }
        }
        return rtrim(rtrim($total, '0'), '.') ?: '0';
    }

    public function moneyOut(): string
    {
        $total = '0';
        foreach ($this->transactions as $t) {
            if (in_array($t['type'], ['refund', 'supplier_payment', 'purchase', 'expense'])) {
                $total = bcadd($total, (string) $t['amount'], 2);
            }
        }
        return rtrim(rtrim($total, '0'), '.') ?: '0';
    }

    public function netCash(): string
    {
        return bcsub($this->moneyIn(), $this->moneyOut(), 2);
    }
};
?>

<div class="space-y-8">
    <x-page-header>
        <x-slot:title>
            <div class="flex items-center gap-4">
                {{ __('finances.title') }}
                <flux:radio.group size="sm" variant="segmented" wire:model.live="tab">
                    <flux:radio value="overview" :label="__('finances.overview')" checked></flux:radio>
                    <flux:radio value="ledger" :label="__('finances.ledger')"></flux:radio>
                </flux:radio.group>
            </div>
        </x-slot:title>
        <x-slot:actions>
            <flux:select wire:model="dateFrom">
                <flux:select.option value="">{{ __('finances.from_date') }}</flux:select.option>
            </flux:select>
            <flux:select wire:model="dateTo">
                <flux:select.option value="">{{ __('finances.to_date') }}</flux:select.option>
            </flux:select>
            <flux:select wire:model="typeFilter">
                @foreach ($types as $value => $label)
                    <flux:select.option wire:key="finance-type-{{ $value }}" value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </x-slot:actions>
    </x-page-header>

    @if ($tab == 'ledger')
        <div class="grid grid-cols-3 gap-6">
            <x-info-card value="+{{ $this->moneyIn() }}" color="green">
                <x-slot:title>
                    <flux:text>{{ __('finances.money_in') }}</flux:text>
                </x-slot:title>
                <x-slot:subtitle>
                    <flux:text variant="muted">{{ __('finances.payments_deposits_tips') }}</flux:text>
                </x-slot:subtitle>
            </x-info-card>

            <x-info-card value="-{{ $this->moneyOut() }}" color="red">
                <x-slot:title>
                    <flux:text>{{ __('finances.money_out') }}</flux:text>
                </x-slot:title>
                <x-slot:subtitle>
                    <flux:text variant="muted">{{ __('finances.suppliers_operating_refunds') }}</flux:text>
                </x-slot:subtitle>
            </x-info-card>

            <x-info-card value="{{ bccomp($this->netCash(), '0', 2) >= 0 ? '+' : '-' }}{{ $this->netCash() }}">
                <x-slot:title>
                    <flux:text>{{ __('finances.net_cash') }}</flux:text>
                </x-slot:title>
                <x-slot:subtitle>
                    <flux:text variant="muted">{{ __('finances.for_selected_filters') }}</flux:text>
                </x-slot:subtitle>
            </x-info-card>
        </div>
        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('payments.date') }}</flux:table.column>
                    <flux:table.column>{{ __('finances.type') }}</flux:table.column>
                    <flux:table.column>{{ __('finances.related_record') }}</flux:table.column>
                    <flux:table.column>{{ __('payments.label') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($transactions as $txn)
                        <flux:table.row wire:key="txn-{{ $txn['date']->timestamp }}-{{ $txn['type'] }}-{{ $txn['amount'] }}">
                            <flux:table.cell class="py-4 font-mono">{{ $txn['date']->format('d M Y H:i') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="{{ $txn['type'] === 'refund' || $txn['type'] === 'supplier_payment' || $txn['type'] === 'purchase' || $txn['type'] === 'expense' ? 'red' : 'green' }}">
                                    {{ $txn['typeLabel'] }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell variant="strong">{{ $txn['reference'] ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $txn['description'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="font-mono {{ bccomp($txn['amount'], '0', 2) > 0 && in_array($txn['type'], ['refund', 'supplier_payment', 'purchase', 'expense']) ? 'text-red-600' : 'text-green-600' }}">
                                {{ $txn['type'] === 'refund' || $txn['type'] === 'supplier_payment' || $txn['type'] === 'purchase' || $txn['type'] === 'expense' ? '-' : '+' }}€{{ $txn['amount'] }}
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-8 text-center">
                                <flux:text variant="muted">{{ __('finances.no_transactions') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif

    @if ($tab == 'overview')
        <div class="space-y-8" wire:transition>
            <div class="grid grid-cols-2 gap-8">
                <flux:card>
                    <flux:card.header>
                        <flux:card.heading>{{ __('finances.cash_flow') }}</flux:card.heading>
                        <flux:card.subheading>{{ __('finances.net_this_month') }}</flux:card.subheading>
                    </flux:card.header>
                    <flux:card.body>
                        {{-- Chart here --}}
                    </flux:card.body>
                </flux:card>

                <flux:card>
                    <flux:card.header>
                        <flux:card.heading>{{ __('finances.top_services_by_margin') }}</flux:card.heading>
                        <flux:card.subheading>{{ __('finances.this_month') }}</flux:card.subheading>
                    </flux:card.header>
                    <flux:card.body>
                        {{-- Chart here --}}
                    </flux:card.body>
                    <flux:card.footer>
                        <flux:text variant="muted" class="flex items-center">
                            {{ __('finances.procedures_completed') }}
                            <flux:icon name="dot-ph" class="-mx-1" />
                            {{ __('finances.charged_total') }}
                        </flux:text>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    @endif
</div>

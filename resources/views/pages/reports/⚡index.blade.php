<?php

use App\Queries\Reports\PurchasingReportQuery;
use App\Queries\Reports\ReportsQuery;
use Carbon\Carbon;
use Livewire\Component;

new class extends Component
{
    public string $tab = 'revenue-clients';
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public array $revenue = [];
    public array $byService = [];
    public array $byCategory = [];
    public array $completed = [];
    public array $clientDebts = [];
    public array $clientCredits = [];
    public array $totals = [];

    public array $purchasing = [];

    public function mount(): void
    {
        $this->load();
    }

    public function updatedTab(): void
    {
        $this->load();
    }

    public function updatedDateFrom(): void
    {
        $this->load();
    }

    public function updatedDateTo(): void
    {
        $this->load();
    }

    public function load(): void
    {
        $query = app(ReportsQuery::class);

        $this->revenue = $query->revenueByPeriod($this->dateFrom, $this->dateTo);
        $this->byService = $query->revenueByService($this->dateFrom, $this->dateTo);
        $this->byCategory = $query->revenueByCategory($this->dateFrom, $this->dateTo);
        $this->completed = $query->completedServices($this->dateFrom, $this->dateTo);
        $this->clientDebts = $query->clientDebts($this->dateFrom, $this->dateTo);
        $this->clientCredits = $query->clientCreditBalances();
        $this->totals = $query->totals($this->dateFrom, $this->dateTo);

        $purchasingQuery = app(PurchasingReportQuery::class);
        $this->purchasing = $purchasingQuery->purchasingReport($this->dateFrom, $this->dateTo);
    }

    public function periodLabel(): string
    {
        return $this->revenue['period_label'] ?? __('reports.all_time');
    }

    public function tabs(): array
    {
        return [
            'revenue-clients' => __('reports.revenue_and_clients'),
            'purchasing' => __('reports.purchasing'),
        ];
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('reports.title') }}">
        <x-slot:actions>
            <flux:button variant="primary">
                {{ __('common.export') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    {{-- Tab selector --}}
    <div class="flex items-center gap-4">
        <flux:radio.group size="sm" variant="segmented" wire:model="tab">
            @foreach ($this->tabs() as $value => $label)
                <flux:radio wire:key="report-tab-{{ $value }}" value="{{ $value }}" label="{{ $label }}"></flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:spacer />
        <flux:text variant="muted">{{ __('reports.all_time') }}: {{ $this->periodLabel() }}</flux:text>
    </div>

    {{-- Date range picker --}}
    <div class="flex items-center gap-4">
        <flux:field>
            <flux:label>{{ __('reports.date_from') }}</flux:label>
            <flux:input type="date" wire:model="dateFrom" />
            <flux:error name="dateFrom" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('reports.date_to') }}</flux:label>
            <flux:input type="date" wire:model="dateTo" />
            <flux:error name="dateTo" />
        </flux:field>
        <flux:button variant="primary" wire:click="load">{{ __('reports.apply') }}</flux:button>
    </div>

    {{-- Revenue & Clients tab --}}
    @if ($tab === 'revenue-clients')
        {{-- Revenue cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <x-info-card value="€{{ $this->revenue['service_charges'] }}" color="blue">
                <x-slot:title><flux:text>{{ __('reports.service_charges') }}</flux:text></x-slot:title>
                <x-slot:subtitle><flux:text variant="muted" size="sm">{{ __('reports.revenue_period_def') }}</flux:text></x-slot:subtitle>
            </x-info-card>
            <x-info-card value="€{{ $this->revenue['tips'] }}" color="green">
                <x-slot:title><flux:text>{{ __('reports.tips') }}</flux:text></x-slot:title>
                <x-slot:subtitle><flux:text variant="muted" size="sm">{{ __('reports.revenue_period_def') }}</flux:text></x-slot:subtitle>
            </x-info-card>
            <x-info-card value="€{{ $this->revenue['revenue_combined'] }}" color="indigo">
                <x-slot:title><flux:text>{{ __('reports.revenue_combined') }}</flux:text></x-slot:title>
                <x-slot:subtitle><flux:text variant="muted" size="sm">{{ __('reports.service_charges') }} + {{ __('reports.tips') }}</flux:text></x-slot:subtitle>
            </x-info-card>
            <x-info-card value="€{{ $this->revenue['expenses'] }}" color="amber">
                <x-slot:title><flux:text>{{ __('reports.expenses') }}</flux:text></x-slot:title>
                <x-slot:subtitle><flux:text variant="muted" size="sm">{{ __('reports.net_income_def_short') }}</flux:text></x-slot:subtitle>
            </x-info-card>
            <x-info-card value="€{{ $this->revenue['net_income'] }}" color="{{ bccomp($this->revenue['net_income'], '0', 2) >= 0 ? 'green' : 'red' }}">
                <x-slot:title><flux:text>{{ __('reports.net_income') }}</flux:text></x-slot:title>
                <x-slot:subtitle><flux:text variant="muted" size="sm">{{ __('reports.net_income_definition') }}</flux:text></x-slot:subtitle>
            </x-info-card>
        </div>

        {{-- Totals row --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-info-card value="€{{ $this->totals['charge'] }}" color="blue">
                <x-slot:title><flux:text>{{ __('reports.charge') }}</flux:text></x-slot:title>
            </x-info-card>
            <x-info-card value="€{{ $this->totals['tip'] }}" color="green">
                <x-slot:title><flux:text>{{ __('reports.tips') }}</flux:text></x-slot:title>
            </x-info-card>
            <x-info-card value="€{{ $this->totals['refund'] }}" color="red">
                <x-slot:title><flux:text>{{ __('reports.refund') }}</flux:text></x-slot:title>
            </x-info-card>
        </div>

        {{-- Revenue by service --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.revenue_by_service') }}</flux:card.heading>
                <flux:card.subheading>{{ __('reports.revenue_period_def') }}</flux:card.subheading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->byService))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_data') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('services.service_name') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->byService as $item)
                                <flux:table.row wire:key="service-{{ $item['name'] }}">
                                    <flux:table.cell class="py-4">{{ $item['name'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['amount'] }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                            <flux:table.row wire:key="total-service">
                                <flux:table.cell class="py-4 font-semibold">{{ __('reports.totals') }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono font-semibold">€{{ $this->revenue['service_charges'] }}</flux:table.cell>
                            </flux:table.row>
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Revenue by category --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.revenue_by_category') }}</flux:card.heading>
                <flux:card.subheading>{{ __('reports.revenue_period_def') }}</flux:card.subheading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->byCategory))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_data') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('services.category') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->byCategory as $item)
                                <flux:table.row wire:key="category-{{ $item['category'] }}">
                                    <flux:table.cell class="py-4">{{ $item['category'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['amount'] }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Completed services & appointment counts --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.completed_services') }}</flux:card.heading>
                <flux:card.subheading>{{ __('reports.appointment_counts') }}</flux:card.subheading>
            </flux:card.header>
            <flux:card.body class="space-y-4">
                <div class="flex items-center justify-between">
                    <flux:text variant="strong">{{ __('reports.completed_services') }}</flux:text>
                    <flux:text class="font-mono font-semibold">{{ $this->completed['count'] }}</flux:text>
                </div>
                <flux:table bleed container size="sm">
                    <flux:table.columns>
                        <flux:table.column>{{ __('appointments.status') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($this->completed['by_status'] as $status => $count)
                            <flux:table.row wire:key="status-{{ $status }}">
                                <flux:table.cell class="py-3">{{ __("appointments.{$status}") }}</flux:table.cell>
                                <flux:table.cell align="end" class="font-mono">{{ $count }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card.body>
        </flux:card>

        {{-- Client debts --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.client_debts') }}</flux:card.heading>
                <flux:card.subheading>{{ __('reports.client_debt_def') }}</flux:card.subheading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->clientDebts))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_data') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('clients.name') }}</flux:table.column>
                            <flux:table.column>{{ __('clients.phone') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.remaining_debt') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->clientDebts as $debt)
                                <flux:table.row wire:key="debt-{{ $debt['client_id'] }}">
                                    <flux:table.cell class="py-4">{{ $debt['name'] }}</flux:table.cell>
                                    <flux:table.cell>{{ $debt['phone'] ?? '—' }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono text-red-600">€{{ $debt['debt'] }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Client credit balances --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.client_credit_balances') }}</flux:card.heading>
                <flux:card.subheading>{{ __('reports.client_credit_def') }}</flux:card.subheading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->clientCredits))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_data') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('clients.name') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('credits.available_credit') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->clientCredits as $credit)
                                <flux:table.row wire:key="credit-{{ $credit['client_id'] }}">
                                    <flux:table.cell class="py-4">{{ $credit['name'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono text-green-600">€{{ $credit['balance'] }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>
    @endif

    {{-- Purchasing tab --}}
    @if ($tab === 'purchasing')
        <flux:text variant="muted">{{ __('reports.purchasing_def') }}</flux:text>

        {{-- Purchase costs --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.purchase_costs') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->purchasing['purchase_costs']))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_data') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('reports.product') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.quantity') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.total_cost') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->purchasing['purchase_costs'] as $item)
                                <flux:table.row wire:key="purchase-{{ $item['product'] }}">
                                    <flux:table.cell class="py-4">{{ $item['product'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">{{ $item['quantity'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['cost'] }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Supplier balances --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.supplier_balances') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->purchasing['supplier_balances']))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_supplier_payables') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('reports.supplier') }}</flux:table.column>
                            <flux:table.column>{{ __('reports.total_cost') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.paid') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.balance') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.due_on') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.status') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->purchasing['supplier_balances'] as $item)
                                <flux:table.row wire:key="supplier-{{ $item['supplier'] }}-{{ $item['due_on'] }}">
                                    <flux:table.cell class="py-4">{{ $item['supplier'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['total_cost'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['paid'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono text-red-600">€{{ $item['balance'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">{{ $item['due_on'] }}</flux:table.cell>
                                    <flux:table.cell align="end">
                                        <flux:badge size="sm" color="{{ $item['status'] === 'overdue' ? 'red' : 'amber' }}">
                                            {{ __("reports.{$item['status']}") }}
                                        </flux:badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Inventory --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.inventory') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->purchasing['inventory']))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_data') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('reports.product') }}</flux:table.column>
                            <flux:table.column>{{ __('reports.unit') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.quantity') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.min_stock') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.status') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->purchasing['inventory'] as $item)
                                <flux:table.row wire:key="inventory-{{ $item['product'] }}">
                                    <flux:table.cell class="py-4">{{ $item['product'] }}</flux:table.cell>
                                    <flux:table.cell>{{ $item['unit'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono text-{{ ($item['negative'] ? 'red' : ($item['low'] ? 'amber' : 'gray')) }}">{{ $item['quantity'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">{{ $item['min_stock'] }}</flux:table.cell>
                                    <flux:table.cell align="end">
                                        @if ($item['negative'])
                                            <flux:badge size="sm" color="red">{{ __('reports.negative_stock') }}</flux:badge>
                                        @elseif ($item['low'])
                                            <flux:badge size="sm" color="amber">{{ __('reports.low_stock') }}</flux:badge>
                                        @else
                                            <flux:badge size="sm" color="green">{{ __('reports.ok') }}</flux:badge>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Service margins --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.service_margins') }}</flux:card.heading>
                <flux:card.subheading>{{ __('reports.incomplete_cost_def') }}</flux:card.subheading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->purchasing['service_margins']))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_service_margins') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('reports.service') }}</flux:table.column>
                            <flux:table.column>{{ __('reports.product') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.material_cost') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.service_charge') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.margin') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('reports.date') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->purchasing['service_margins'] as $item)
                                <flux:table.row wire:key="margin-{{ $item['service'] }}-{{ $item['date'] }}">
                                    <flux:table.cell class="py-4">{{ $item['service'] }}</flux:table.cell>
                                    <flux:table.cell>{{ $item['product'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['material_cost'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['service_charge'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono {{ bccomp($item['margin'], '0', 2) < 0 ? 'text-red-600' : '' }}">{{ $item['margin'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono text-xs">{{ $item['date'] }}</flux:table.cell>
                                    @if ($item['cost_incomplete'])
                                        <flux:table.cell align="end">
                                            <flux:badge size="sm" color="amber">{{ __('reports.cost_incomplete') }}</flux:badge>
                                        </flux:table.cell>
                                    @endif
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>

        {{-- Other expenses --}}
        <flux:card>
            <flux:card.header>
                <flux:card.heading>{{ __('reports.other_expenses') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body>
                @if (empty($this->purchasing['other_expenses']))
                    <flux:text variant="muted" class="text-center py-8">{{ __('reports.no_other_expenses') }}</flux:text>
                @else
                    <flux:table bleed container>
                        <flux:table.columns>
                            <flux:table.column>{{ __('reports.category') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('payments.amount') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->purchasing['other_expenses'] as $item)
                                <flux:table.row wire:key="expense-{{ $item['category'] }}">
                                    <flux:table.cell class="py-4">{{ $item['category'] }}</flux:table.cell>
                                    <flux:table.cell align="end" class="font-mono">€{{ $item['amount'] }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card.body>
        </flux:card>
    @endif
</div>

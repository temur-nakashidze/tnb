<?php

use App\Queries\Reports\DashboardQuery;
use Livewire\Component;

new class extends Component
{
    public string $period = 'today';
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public array $dashboard = [];

    public function mount(): void
    {
        $this->loadDashboard();
    }

    public function updatedPeriod(): void
    {
        $this->loadDashboard();
    }

    public function updatedDateFrom(): void
    {
        $this->loadDashboard();
    }

    public function updatedDateTo(): void
    {
        $this->loadDashboard();
    }

    public function loadDashboard(): void
    {
        $this->dashboard = app(DashboardQuery::class)->dashboard(
            $this->period,
            $this->dateFrom,
            $this->dateTo,
        );
    }

    public function periods(): array
    {
        return [
            'today' => __('dashboard.today'),
            'week' => __('dashboard.this_week'),
            'month' => __('dashboard.this_month'),
            'custom' => __('dashboard.custom'),
        ];
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('dashboard.title') }}">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="$dispatch('open-create-appointment')">
                {{ __('appointments.new_appointment') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    {{-- Period filter --}}
    <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-2">
            <flux:radio.group size="sm" variant="segmented" wire:model="period">
                @foreach ($this->periods() as $value => $label)
                    <flux:radio wire:key="dashboard-period-{{ $value }}" value="{{ $value }}" label="{{ $label }}"></flux:radio>
                @endforeach
            </flux:radio.group>
            @if ($period === 'custom')
                <flux:field class="ml-3">
                    <flux:label>{{ __('dashboard.from_date') }}</flux:label>
                    <flux:input type="date" wire:model="dateFrom" />
                </flux:field>
                <flux:field class="ml-3">
                    <flux:label>{{ __('dashboard.to_date') }}</flux:label>
                    <flux:input type="date" wire:model="dateTo" />
                </flux:field>
            @endif
        </div>
        <flux:spacer />
    </div>

    {{-- Info cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <x-info-card value="€{{ $dashboard['service_charges'] }}" color="blue">
            <x-slot:title><flux:text>{{ __('dashboard.service_charges') }}</flux:text></x-slot:title>
            <x-slot:subtitle>
                <flux:text size="sm" variant="muted">{{ __('dashboard.for_this_period') }}</flux:text>
                <flux:text variant="muted" class="mt-1">+€{{ $dashboard['tips'] }} {{ __('dashboard.tips') }}</flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="€{{ $dashboard['client_debt'] }}" color="red">
            <x-slot:title><flux:text>{{ __('dashboard.client_debt') }}</flux:text></x-slot:title>
            <x-slot:subtitle>
                <flux:text size="sm" variant="muted">{{ __('dashboard.right_now') }}</flux:text>
                <flux:text variant="muted" class="mt-1">{{ __('dashboard.client_debt_links') }}</flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="€{{ $dashboard['supplier_debt'] }}" color="amber">
            <x-slot:title><flux:text>{{ __('dashboard.supplier_debt') }}</flux:text></x-slot:title>
            <x-slot:subtitle>
                <flux:text size="sm" variant="muted">{{ __('dashboard.right_now') }}</flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="{{ $dashboard['appointment_count'] }}" color="green">
            <x-slot:title><flux:text>{{ __('dashboard.appointment_count') }}</flux:text></x-slot:title>
            <x-slot:subtitle>
                <flux:text size="sm" variant="muted">{{ __('dashboard.for_this_period') }}</flux:text>
            </x-slot:subtitle>
        </x-info-card>
    </div>

    {{-- Warnings --}}
    @if ($dashboard['has_overdue_supplier_payment'] || $dashboard['has_negative_or_low_stock'])
        <flux:card variant="filled" color="amber" body="inset">
            <flux:card.body class="space-y-2">
                @if ($dashboard['has_overdue_supplier_payment'])
                    <div class="flex items-start gap-2">
                        <flux:icon name="alert-triangle" class="w-5 h-5" />
                        <flux:text>{{ __('dashboard.overdue_supplier_payment_warning') }}</flux:text>
                    </div>
                @endif
                @if ($dashboard['has_negative_or_low_stock'])
                    <div class="flex items-start gap-2">
                        <flux:icon name="alert-triangle" class="w-5 h-5" />
                        <flux:text>{{ __('dashboard.negative_or_low_stock_warning') }}</flux:text>
                    </div>
                @endif
            </flux:card.body>
        </flux:card>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Upcoming appointments --}}
        <div class="col-span-1 lg:col-span-2 space-y-8">
            <flux:card body="inset" variant="filled">
                <flux:card.header>
                    <flux:card.heading>{{ __('dashboard.upcoming_appointments') }}</flux:card.heading>
                    <flux:card.actions>
                        <flux:button wire:navigate :href="route('appointments.index')" variant="ghost" size="sm">
                            {{ __('dashboard.open_calendar') }}
                        </flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:item.group class="rounded-lg">
                    @forelse ($dashboard['upcoming_appointments'] as $appointment)
                        <flux:item wire:key="appt-{{ $appointment['id'] }}">
                            <flux:text size="lg" class="font-mono mr-6">
                                {{ \Carbon\Carbon::parse($appointment['starts_at'])->format('H:i') }}
                            </flux:text>
                            <flux:item.heading>{{ $appointment['client'] }}</flux:item.heading>
                            <flux:item.subheading>{{ __('appointments.final_charge') }} €{{ $appointment['final_charge'] }}</flux:item.subheading>
                            <flux:item.actions>
                                <flux:badge size="sm" color="{{ $appointment['status'] === 'scheduled' ? 'blue' : 'gray' }}">
                                    {{ __("appointments.{$appointment['status']}") }}
                                </flux:badge>
                            </flux:item.actions>
                        </flux:item>
                    @empty
                        <flux:text variant="muted" class="text-center py-8">{{ __('dashboard.no_upcoming_appointments') }}</flux:text>
                    @endforelse
                </flux:item.group>
            </flux:card>

            {{-- Recent financial transactions --}}
            <flux:card body="inset" variant="filled">
                <flux:card.header>
                    <flux:card.heading>{{ __('dashboard.recent_transactions') }}</flux:card.heading>
                    <flux:card.actions>
                        <flux:button wire:navigate :href="route('finances.index')" variant="ghost" size="sm">
                            {{ __('dashboard.full_ledger') }}
                        </flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:item.group class="rounded-lg">
                    @forelse ($dashboard['recent_transactions'] as $txn)
                        <flux:item wire:key="txn-{{ $txn['date']->timestamp }}-{{ $txn['type'] }}-{{ $txn['amount'] }}">
                            <flux:item.heading>{{ $txn['reference'] ?? '—' }}</flux:item.heading>
                            <flux:item.subheading>{{ $txn['date']->format('d M Y H:i') }} — {{ $txn['description'] }}</flux:item.subheading>
                            <flux:item.actions>
                                <flux:text class="font-mono {{ $txn['type'] === 'refund' || $txn['type'] === 'supplier_payment' || $txn['type'] === 'purchase' || $txn['type'] === 'expense' ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $txn['type'] === 'refund' || $txn['type'] === 'supplier_payment' || $txn['type'] === 'purchase' || $txn['type'] === 'expense' ? '-' : '+' }}€{{ $txn['amount'] }}
                                </flux:text>
                            </flux:item.actions>
                        </flux:item>
                    @empty
                        <flux:text variant="muted" class="text-center py-8">{{ __('dashboard.no_recent_transactions') }}</flux:text>
                    @endforelse
                </flux:item.group>
            </flux:card>
        </div>

        {{-- Inventory alerts + Supplier payables --}}
        <div class="col-span-1 lg:col-span-1 space-y-8">
            <flux:card body="inset" variant="filled">
                <flux:card.header>
                    <flux:card.heading>{{ __('dashboard.inventory_alerts') }}</flux:card.heading>
                    <flux:card.actions>
                        <flux:button wire:navigate :href="route('inventory.index')" variant="ghost" size="sm">
                            {{ __('dashboard.manage_stock') }}
                        </flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:item.group class="rounded-lg">
                    @forelse ($dashboard['low_stock'] as $stock)
                        <flux:item wire:key="stock-{{ $stock['id'] }}">
                            <flux:item.heading>{{ $stock['name'] }}</flux:item.heading>
                            <flux:item.subheading>{{ __('dashboard.low_stock') }}: {{ $stock['min_stock'] }} {{ $stock['unit'] }}</flux:item.subheading>
                            <flux:item.actions>
                                <flux:badge size="sm" color="{{ $stock['negative'] ? 'red' : 'amber' }}">
                                    {{ $stock['negative'] ? __('dashboard.negative_stock') : __('dashboard.low_stock') }}
                                </flux:badge>
                            </flux:item.actions>
                        </flux:item>
                    @empty
                        <flux:text variant="muted" class="text-center py-8">{{ __('dashboard.no_low_stock') }}</flux:text>
                    @endforelse
                </flux:item.group>
            </flux:card>

            <flux:card body="inset" variant="filled">
                <flux:card.header>
                    <flux:card.heading>{{ __('dashboard.supplier_payables') }}</flux:card.heading>
                    <flux:card.actions>
                        <flux:button wire:navigate :href="route('purchases.index')" variant="ghost" size="sm">
                            {{ __('dashboard.all_suppliers') }}
                        </flux:button>
                    </flux:card.actions>
                </flux:card.header>
                <flux:item.group class="rounded-lg">
                    @forelse ($dashboard['upcoming_supplier_payments'] as $payment)
                        <flux:item wire:key="payable-{{ $payment['supplier'] }}-{{ $payment['due_on'] }}">
                            <flux:item.heading class="flex items-center gap-2">
                                {{ $payment['supplier'] }}
                                <flux:badge size="sm" color="{{ $payment['status'] === 'overdue' ? 'red' : 'amber' }}">
                                    {{ __("appointments.{$payment['status']}") }}
                                </flux:badge>
                            </flux:item.heading>
                            <flux:item.subheading>{{ __('dashboard.due') }} {{ \Carbon\Carbon::parse($payment['due_on'])->format('d M Y') }}</flux:item.subheading>
                            <flux:item.actions>
                                <flux:text class="font-mono" size="lg">-€{{ $payment['payable'] }}</flux:text>
                            </flux:item.actions>
                        </flux:item>
                    @empty
                        <flux:text variant="muted" class="text-center py-8">{{ __('dashboard.no_supplier_payables') }}</flux:text>
                    @endforelse
                </flux:item.group>
            </flux:card>
        </div>
    </div>
</div>

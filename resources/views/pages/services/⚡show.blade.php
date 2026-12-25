<?php

use App\Models\Service;
use App\Models\StockMovement;
use App\Queries\Services\ServiceMaterialCostQuery;
use Livewire\Component;

new class extends Component
{
    public Service $service;

    public array $materialRows = [];
    public string $estimatedTotal = '0';
    public bool $estimatedUnknown = false;
    public string $stockQuantity = '0';
    public string $defaultPrice = '0';

    public function mount(Service $service): void
    {
        $this->service = $service->load('materials.product');
        $this->defaultPrice = (string) $service->default_price;

        $estimate = app(ServiceMaterialCostQuery::class)->estimate($service);

        $this->materialRows = array_map(fn (array $row): array => [
            'product' => $row['material']->product,
            'quantity' => (string) $row['material']->default_quantity,
            'unit_cost' => $row['unit_cost'],
            'cost' => $row['cost'],
            'stock' => $this->currentStock($row['material']->product_id),
        ], $estimate['rows']);

        $this->estimatedTotal = $estimate['total'];
        $this->estimatedUnknown = $estimate['unknown'];
    }

    private function currentStock(int $productId): string
    {
        $balance = StockMovement::query()
            ->where('product_id', $productId)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->reduce(fn (string $carry, StockMovement $movement): string => bcadd($carry, (string) $movement->quantity, 3), '0');

        return rtrim(rtrim($balance, '0'), '.') ?: '0';
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ $service->name }}">
        <x-slot:actions>
            <flux:button href="{{ route('services.index') }}" icon="arrow-left">{{ __('common.back') }}</flux:button>
            <flux:button variant="primary" icon="pencil-square" href="{{ route('services.edit', $service) }}">
                {{ __('services.edit') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-6">
        <x-info-card
            value="€{{ $defaultPrice }}"
            color="neutral"
        >
            <x-slot:title><flux:text>{{ __('services.default_price') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card
            value="{{ count($service->materials) }}"
            color="neutral"
        >
            <x-slot:title><flux:text>{{ __('services.required_materials') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card
            value="{{ $estimatedUnknown ? __('services.cost_unknown') : '€'.$estimatedTotal }}"
            color="{{ $estimatedUnknown ? 'amber' : 'neutral' }}"
        >
            <x-slot:title><flux:text>{{ __('services.estimated_material_cost') }}</flux:text></x-slot:title>
        </x-info-card>

        <x-info-card
            value="{{ __('services.completed_placeholder') }}"
            color="neutral"
        >
            <x-slot:title><flux:text>{{ __('services.completed') }}</flux:text></x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted" class="text-xs">{{ __('services.completed_count_placeholder') }}</flux:text>
            </x-slot:subtitle>
        </x-info-card>
    </div>

    <flux:card variant="filled" body="inset">
        <flux:card.header>
            <flux:card.heading>{{ __('services.required_materials') }}</flux:card.heading>
        </flux:card.header>

        <flux:table bleed>
            <flux:table.columns>
                <flux:table.column>{{ __('services.product') }}</flux:table.column>
                <flux:table.column>{{ __('services.quantity') }}</flux:table.column>
                <flux:table.column>{{ __('services.default_price') }}</flux:table.column>
                <flux:table.column align="end">{{ __('services.estimated_material_cost') }}</flux:table.column>
                <flux:table.column align="end">{{ __('inventory.current_stock') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($materialRows as $row)
                    <flux:table.row wire:key="material-{{ $row['product']->id }}">
                        <flux:table.cell class="py-4">{{ $row['product']->name }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $row['quantity'] }} {{ $row['product']->unit === 'custom' ? $row['product']->custom_unit : $row['product']->unit }}</flux:table.cell>
                        <flux:table.cell class="font-mono">{{ $row['unit_cost'] ?? __('services.cost_unknown') }}</flux:table.cell>
                        <flux:table.cell align="end" class="font-mono">{{ $row['cost'] !== null ? '€'.$row['cost'] : __('services.cost_unknown') }}</flux:table.cell>
                        <flux:table.cell align="end" class="font-mono">{{ $row['stock'] }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-8 text-center">
                            <flux:text variant="muted">{{ __('services.no_materials') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        <flux:card.footer class="flex gap-4">
            <flux:text size="lg" variant="muted">{{ __('services.total_planned_cost') }}</flux:text>
            <flux:text size="xl" variant="strong" class="font-medium font-mono">
                {{ $estimatedUnknown ? __('services.cost_unknown') : '€'.$estimatedTotal }}
            </flux:text>
        </flux:card.footer>
    </flux:card>
</div>

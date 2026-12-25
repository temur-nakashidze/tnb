<?php

use App\Models\Product;
use App\Models\PurchaseItem;
use App\Queries\Inventory\InventoryQuery;
use App\Queries\Inventory\StockQuery;
use Livewire\Component;

new class extends Component
{
    public Product $product;
    public array $ledger = [];
    public array $purchaseItems = [];
    public string $currentQuantity = '0';
    public string $estimatedUnitCost = '0';
    public bool $stockNegative = false;
    public bool $stockLow = false;

    public function mount(Product $product): void
    {
        $this->product = $product;
        $stockQuery = app(StockQuery::class);
        $inventoryQuery = app(InventoryQuery::class);
        $stock = $stockQuery->quantityAndFlags($product);

        $this->currentQuantity = $stock['quantity'];
        $this->stockNegative = $stock['negative'];
        $this->stockLow = $stock['low'];
        $this->estimatedUnitCost = $inventoryQuery->estimatedUnitCost($product);
        $this->ledger = $inventoryQuery->ledger($product);
        $this->purchaseItems = PurchaseItem::query()
            ->where('product_id', $product->id)
            ->with('purchase.supplier')
            ->latest()
            ->get()
            ->all();
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ $product->name }}" subtitle="{{ $product->unit === 'custom' ? $product->custom_unit : $product->unit }}">
        <x-slot:actions>
            <flux:button href="{{ route('inventory.index') }}" icon="arrow-left">{{ __('common.back') }}</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <x-info-card
            value="{{ $currentQuantity }}"
            color="{{ $stockNegative ? 'red' : ($stockLow ? 'amber' : null) }}"
        >
            <x-slot:title><flux:text>{{ __('inventory.current_stock') }}</flux:text></x-slot:title>
        </x-info-card>
        <x-info-card value="€{{ $estimatedUnitCost }}">
            <x-slot:title><flux:text>{{ __('inventory.estimated_unit_cost') }}</flux:text></x-slot:title>
        </x-info-card>
        <x-info-card value="{{ $product->min_stock }}">
            <x-slot:title><flux:text>{{ __('inventory.min_stock') }}</flux:text></x-slot:title>
        </x-info-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <flux:card class="lg:col-span-2" variant="filled" body="inset">
            <flux:card.header>
                <flux:card.heading>{{ __('inventory.stock_movement') }}</flux:card.heading>
            </flux:card.header>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('inventory.occurred_at') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.reason') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('inventory.quantity') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('inventory.current_stock') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($ledger as $row)
                        <flux:table.row wire:key="movement-{{ $row['movement']->id }}">
                            <flux:table.cell class="font-mono">{{ $row['movement']->occurred_at->format('d M Y H:i') }}</flux:table.cell>
                            <flux:table.cell>
                                {{ $row['movement']->reason }}
                                @if ($row['movement']->note)
                                    <flux:text variant="muted">{{ $row['movement']->note }}</flux:text>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="end" class="font-mono">{{ $row['movement']->quantity }}</flux:table.cell>
                            <flux:table.cell align="end" class="font-mono font-semibold">{{ $row['balance'] }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4" class="py-8 text-center">
                                <flux:text variant="muted">{{ __('inventory.no_movements') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>

        <flux:card variant="filled" body="inset">
            <flux:card.header><flux:card.heading>{{ __('inventory.product_details') }}</flux:card.heading></flux:card.header>
            <flux:item.group>
                <flux:item>
                    <flux:item.subheading>{{ __('inventory.unit') }}</flux:item.subheading>
                    <flux:item.actions>{{ $product->unit === 'custom' ? $product->custom_unit : $product->unit }}</flux:item.actions>
                </flux:item>
                <flux:item>
                    <flux:item.subheading>{{ __('inventory.status') }}</flux:item.subheading>
                    <flux:item.actions>{{ $product->is_active ? __('inventory.active') : __('inventory.inactive') }}</flux:item.actions>
                </flux:item>
            </flux:item.group>
        </flux:card>
    </div>
</div>

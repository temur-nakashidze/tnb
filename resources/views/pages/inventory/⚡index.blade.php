<?php

use App\Livewire\Forms\ProductEntryForm;
use App\Queries\Inventory\StockQuery;
use App\Queries\Inventory\InventoryQuery;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public array $categories = [];
    public array $inventoryOverview = [
        'active' => 0,
        'low' => 0,
        'negative' => 0,
        'stock_value' => '0',
    ];
    public string $search = '';
    public bool $showProductModal = false;
    public bool $confirmProductDelete = false;
    #[Locked]
    public ?int $editingProductId = null;
    #[Locked]
    public ?int $productToDelete = null;
    public ProductEntryForm $productForm;

    public bool $showCategoryModal = false;
    public bool $confirmCategoryDelete = false;
    #[Locked]
    public ?int $editingCategoryId = null;
    #[Locked]
    public ?int $categoryToDelete = null;
    public array $categoryForm = [
        'name' => '',
        'is_active' => true,
    ];
    public bool $showMovementModal = false;
    #[Locked]
    public ?int $movementProductId = null;
    public array $movementForm = [
        'type' => 'manual_increase',
        'quantity' => '1',
        'stock_cost_layer_id' => null,
        'reason' => '',
        'note' => '',
        'occurred_at' => '',
    ];

    public function mount(): void
    {
        $this->loadRecords();
    }

    public function updatedSearch(): void
    {
        $this->loadRecords();
    }

    public function openMovementModal(int $productId): void
    {
        $this->movementProductId = $productId;
        $this->movementForm = [
            'type' => 'manual_increase',
            'quantity' => '1',
            'stock_cost_layer_id' => null,
            'reason' => '',
            'note' => '',
            'occurred_at' => now()->format('Y-m-d\TH:i'),
        ];
        $this->resetValidation();
        $this->showMovementModal = true;
    }

    public function updatedMovementFormType(): void
    {
        if ($this->movementForm['type'] !== 'manual_decrease') {
            $this->movementForm['stock_cost_layer_id'] = null;
        }
    }

    #[Computed]
    public function availableCostLayers(): array
    {
        if ($this->movementProductId === null) {
            return [];
        }

        return app(InventoryQuery::class)->availableCostLayers($this->movementProductId);
    }

    public function projectedQuantity(): string
    {
        if (!$this->movementProductId) {
            return '0';
        }

        $current = app(StockQuery::class)->quantityForProduct($this->movementProductId);
        $quantity = trim((string) $this->movementForm['quantity']);

        if (!is_numeric($quantity) || bccomp($quantity, '0', 3) === 0) {
            return $current;
        }

        if ($this->movementForm['type'] === 'manual_decrease') {
            $quantity = '-' . ltrim($quantity, '-');
        } elseif ($this->movementForm['type'] === 'manual_increase') {
            $quantity = ltrim($quantity, '+');
        }

        return rtrim(rtrim(bcadd($current, $quantity, 3), '0'), '.') ?: '0';
    }

    public function saveMovement(): void
    {
        $this->validate([
            'movementForm.type' => ['required', 'in:manual_increase,manual_decrease,correction'],
            'movementForm.quantity' => ['required', 'numeric', 'decimal:0,3'],
            'movementForm.stock_cost_layer_id' => ['nullable', 'integer', 'exists:stock_cost_layers,id'],
            'movementForm.reason' => ['required', 'string', 'max:255'],
            'movementForm.note' => ['nullable', 'string'],
            'movementForm.occurred_at' => ['required', 'date'],
        ]);

        app(\App\Actions\Inventory\RecordStockMovement::class)->handle([
            'product_id' => $this->movementProductId,
            'type' => $this->movementForm['type'],
            'quantity' => $this->movementForm['quantity'],
            'stock_cost_layer_id' => $this->movementForm['stock_cost_layer_id'] ?: null,
            'reason' => $this->movementForm['reason'],
            'note' => $this->movementForm['note'] ?: null,
            'occurred_at' => $this->movementForm['occurred_at'],
            'request_key' => (string) Str::uuid(),
            'reverses_id' => null,
        ]);

        $this->showMovementModal = false;
        $this->loadRecords();
        $this->dispatch('notify', message: __('inventory.stock_movement_recorded'));
    }

    public function loadRecords(): void
    {
        $inventoryQuery = app(InventoryQuery::class);
        $this->categories = $inventoryQuery->categories()->all();
        $this->inventoryOverview = $inventoryQuery->overview();
    }

    #[Computed]
    public function products(): Collection
    {
        return app(InventoryQuery::class)->products($this->search);
    }

    public function openProductModal(?int $productId = null): void
    {
        $this->resetValidation();
        $this->editingProductId = $productId;

        if ($productId) {
            $product = app(InventoryQuery::class)->findProduct($productId);
            $this->productForm->fill([
                'product_category_id' => $product->product_category_id,
                'name' => $product->name,
                'description' => $product->description ?? '',
                'unit' => $product->unit,
                'custom_unit' => $product->custom_unit ?? '',
                'min_stock' => $product->min_stock,
                'is_active' => $product->is_active,
                'notes' => $product->notes ?? '',
            ]);
        } else {
            $this->resetProductForm();
        }

        $this->showProductModal = true;
    }

    public function saveProduct(): void
    {
        $data = $this->productForm->validate();

        if ($this->editingProductId) {
            app(\App\Actions\Inventory\UpdateProduct::class)->handle(app(InventoryQuery::class)->findProduct($this->editingProductId), $data);
            $message = __('inventory.product_updated');
        } else {
            app(\App\Actions\Inventory\CreateProduct::class)->handle($data);
            $message = __('inventory.product_created');
        }

        $this->showProductModal = false;
        $this->resetProductForm();
        $this->loadRecords();
        $this->dispatch('notify', message: $message);
    }

    public function confirmProductDelete(int $productId): void
    {
        $this->productToDelete = $productId;
        $this->confirmProductDelete = true;
    }

    public function deleteProduct(): void
    {
        if (!$this->productToDelete) {
            return;
        }

        app(\App\Actions\Inventory\DeleteProduct::class)->handle(app(InventoryQuery::class)->findProduct($this->productToDelete));

        $this->confirmProductDelete = false;
        $this->productToDelete = null;
        $this->loadRecords();
        $this->dispatch('notify', message: __('inventory.product_deleted'));
    }

    private function resetProductForm(): void
    {
        $this->editingProductId = null;
        $this->productForm->reset();
    }

    public function openCategoryModal(?int $categoryId = null): void
    {
        $this->resetValidation();
        $this->editingCategoryId = $categoryId;

        if ($categoryId) {
            $category = app(InventoryQuery::class)->findCategory($categoryId);
            $this->categoryForm = [
                'name' => $category->name,
                'is_active' => $category->is_active,
            ];
        } else {
            $this->categoryForm = ['name' => '', 'is_active' => true];
        }

        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $this->validate([
            'categoryForm.name' => ['required', 'string', 'max:255'],
            'categoryForm.is_active' => ['required', 'boolean'],
        ]);

        if ($this->editingCategoryId) {
            app(\App\Actions\Inventory\UpdateProductCategory::class)->handle(app(InventoryQuery::class)->findCategory($this->editingCategoryId), $this->categoryForm);
            $message = __('inventory.category_updated');
        } else {
            app(\App\Actions\Inventory\CreateProductCategory::class)->handle($this->categoryForm);
            $message = __('inventory.category_created');
        }

        $this->showCategoryModal = false;
        $this->editingCategoryId = null;
        $this->categoryForm = ['name' => '', 'is_active' => true];
        $this->loadRecords();
        $this->dispatch('notify', message: $message);
    }

    public function deleteCategory(int $categoryId): void
    {
        app(\App\Actions\Inventory\DeleteProductCategory::class)->handle(app(InventoryQuery::class)->findCategory($categoryId));
        $this->loadRecords();
        $this->dispatch('notify', message: __('inventory.category_deleted'));
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('inventory.title') }}">
        <x-slot:actions>
            <flux:button icon="tag" wire:click="openCategoryModal">{{ __('inventory.add_category') }}</flux:button>
            <flux:button variant="primary" icon="plus" wire:click="openProductModal">{{ __('inventory.add_product') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <x-info-card value="{{ $inventoryOverview['active'] }}">
            <x-slot:title>
                <flux:text>{{ __('inventory.active_products') }}</flux:text>
            </x-slot:title>
        </x-info-card>
        <x-info-card value="{{ $inventoryOverview['low'] }}" color="amber">
            <x-slot:title>
                <flux:text>{{ __('inventory.low_stock') }}</flux:text>
            </x-slot:title>
        </x-info-card>
        <x-info-card value="{{ $inventoryOverview['negative'] }}" color="red">
            <x-slot:title>
                <flux:text>{{ __('inventory.negative_stock') }}</flux:text>
            </x-slot:title>
        </x-info-card>
    </div>

    <div class="space-y-4">
        <div class="flex justify-end">
            <flux:text variant="muted">{{ __('inventory.estimated_stock_value') }}:</flux:text>
            <flux:text class="font-mono font-semibold">€{{ $inventoryOverview['stock_value'] }}</flux:text>
        </div>
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="{{ __('inventory.search_products') }}" class="max-w-md" />

        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('inventory.product') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.category') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.unit') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.current_stock') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.min_stock') }}</flux:table.column>
                    <flux:table.column>{{ __('inventory.status') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->products as $product)
                        <flux:table.row wire:key="product-{{ $product->id }}">
                            <flux:table.cell class="py-4" variant="strong">{{ $product->name }}</flux:table.cell>
                            <flux:table.cell>{{ $product->category?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $product->unit === 'custom' ? $product->custom_unit : $product->unit }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:text
                                    color="{{ $product->stock_negative ? 'red' : ($product->stock_low ? 'amber' : null) }}"
                                    class="font-mono">
                                    {{ $product->current_quantity }}
                                </flux:text>
                            </flux:table.cell>
                            <flux:table.cell class="font-mono">{{ $product->min_stock }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="{{ $product->is_active ? 'green' : 'gray' }}">
                                    {{ $product->is_active ? __('inventory.active') : __('inventory.inactive') }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:dropdown>
                                    <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                    <flux:menu>
                                        <flux:menu.item :href="route('inventory.show', $product)" icon="eye">
                                            {{ __('inventory.view_product') }}</flux:menu.item>
                                        <flux:menu.item icon="arrow-up-circle"
                                            wire:click="openMovementModal({{ $product->id }})">
                                            {{ __('inventory.record_movement') }}</flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item icon="pencil-square"
                                            wire:click="openProductModal({{ $product->id }})">
                                            {{ __('inventory.edit') }}</flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item icon="trash" color="red"
                                            wire:click="confirmProductDelete({{ $product->id }})">
                                            {{ __('inventory.delete') }}</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center">
                                <flux:text variant="muted">{{ __('inventory.no_products') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>

        @if ($categories)
            <flux:card>
                <flux:card.header>
                    <flux:card.heading>{{ __('inventory.categories') }}</flux:card.heading>
                </flux:card.header>
                <div class="p-4 flex flex-wrap gap-2">
                    @foreach ($categories as $category)
                        <flux:badge wire:key="category-{{ $category->id }}" size="sm"
                            color="{{ $category->is_active ? 'green' : 'gray' }}">
                            {{ $category->name }}
                            <button type="button" class="ml-2" wire:click="openCategoryModal({{ $category->id }})"
                                aria-label="{{ __('inventory.edit_category') }}">•</button>
                        </flux:badge>
                    @endforeach
                </div>
            </flux:card>
        @endif
    </div>

    <flux:modal wire:model="showProductModal" name="product-form" variant="bare" class="md:w-xl">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>
                            {{ $editingProductId ? __('inventory.edit_product') : __('inventory.add_product') }}
                        </flux:card.heading>
                    </flux:card.header>
                    <flux:card.body>
                        <form wire:submit="saveProduct" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <flux:field>
                                <flux:label>{{ __('inventory.product') }}</flux:label>
                                <flux:input wire:model="productForm.name" required />
                                <flux:error name="productForm.name" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('inventory.category') }}</flux:label>
                                <flux:select wire:model="productForm.product_category_id">
                                    <flux:select.option value="">{{ __('inventory.no_category') }}
                                    </flux:select.option>
                                    @foreach ($categories as $category)
                                        <flux:select.option wire:key="product-category-option-{{ $category->id }}"
                                            value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="productForm.product_category_id" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('inventory.unit') }}</flux:label>
                                <flux:select wire:model="productForm.unit">
                                    @foreach (['pcs', 'ml', 'g', 'U', 'box', 'vial', 'custom'] as $unit)
                                        <flux:select.option wire:key="product-unit-{{ $unit }}"
                                            value="{{ $unit }}">{{ $unit }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="productForm.unit" />
                            </flux:field>
                            @if ($productForm->unit === 'custom')
                                <flux:field>
                                    <flux:label>{{ __('inventory.custom_unit') }}</flux:label>
                                    <flux:input wire:model="productForm.custom_unit" required />
                                    <flux:error name="productForm.custom_unit" />
                                </flux:field>
                            @endif
                            <flux:field>
                                <flux:label>{{ __('inventory.min_stock') }}</flux:label>
                                <flux:input type="number" min="0" step="0.001"
                                    wire:model="productForm.min_stock" required />
                                <flux:error name="productForm.min_stock" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('inventory.status') }}</flux:label>
                                <flux:toggle wire:model="productForm.is_active">{{ __('inventory.active') }}
                                </flux:toggle>
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('inventory.description') }}</flux:label>
                                <flux:textarea wire:model="productForm.description" rows="2" />
                                <flux:error name="productForm.description" />
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('inventory.notes') }}</flux:label>
                                <flux:textarea wire:model="productForm.notes" rows="2" />
                                <flux:error name="productForm.notes" />
                            </flux:field>
                        </form>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex justify-end gap-2">
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="saveProduct">{{ __('common.save') }}
                            </flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showCategoryModal" name="category-form" variant="bare" class="max-w-md">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft">
                    <flux:card.header>
                        <flux:card.heading>
                            {{ $editingCategoryId ? __('inventory.edit_category') : __('inventory.add_category') }}
                        </flux:card.heading>
                    </flux:card.header>
                    <flux:card.body class="space-y-4">
                        <flux:field>
                            <flux:label>{{ __('inventory.category_name') }}</flux:label>
                            <flux:input wire:model="categoryForm.name" required />
                            <flux:error name="categoryForm.name" />
                        </flux:field>
                        <flux:toggle wire:model="categoryForm.is_active">{{ __('inventory.active') }}</flux:toggle>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex justify-end gap-2">
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="saveCategory">{{ __('common.save') }}
                            </flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="confirmProductDelete" name="delete-product-confirm" variant="bare" class="max-w-md">
        <div class="space-y-6 p-6">
            <flux:heading size="lg">{{ __('inventory.delete_product') }}</flux:heading>
            <flux:text>{{ __('inventory.confirm_delete_product') }}</flux:text>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('confirmProductDelete', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="danger" wire:click="deleteProduct">{{ __('inventory.delete') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showMovementModal" name="stock-movement-form" variant="bare" class="md:w-lg">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft"
                    class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>{{ __('inventory.record_movement') }}</flux:card.heading>
                    </flux:card.header>
                    <flux:card.body>
                        <form wire:submit="saveMovement" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <flux:field>
                                <flux:label>{{ __('inventory.movement_type') }}</flux:label>
                                <flux:select wire:model.live="movementForm.type">
                                    <flux:select.option value="manual_increase">{{ __('inventory.manual_increase') }}
                                    </flux:select.option>
                                    <flux:select.option value="manual_decrease">{{ __('inventory.manual_decrease') }}
                                    </flux:select.option>
                                    <flux:select.option value="correction">{{ __('inventory.correction') }}
                                    </flux:select.option>
                                </flux:select>
                                <flux:error name="movementForm.type" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('inventory.quantity') }}</flux:label>
                                <flux:input type="number" step="0.001" wire:model.live="movementForm.quantity"
                                    required />
                                <flux:error name="movementForm.quantity" />
                            </flux:field>
                            @if ($movementForm['type'] === 'manual_decrease')
                                <flux:field class="sm:col-span-2">
                                    <flux:label>{{ __('inventory.stock_batch') }}</flux:label>
                                    <flux:select wire:model="movementForm.stock_cost_layer_id">
                                        <flux:select.option value="">{{ __('inventory.use_fifo') }}
                                        </flux:select.option>
                                        @foreach ($this->availableCostLayers as $layer)
                                            <flux:select.option value="{{ $layer['id'] }}">
                                                {{ __('inventory.batch_option', ['received_at' => $layer['received_at'], 'quantity' => $layer['quantity'], 'unit_cost' => $layer['unit_cost']]) }}
                                            </flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    <flux:error name="movementForm.stock_cost_layer_id" />
                                </flux:field>
                            @endif
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('inventory.reason') }}</flux:label>
                                <flux:input wire:model="movementForm.reason" required />
                                <flux:error name="movementForm.reason" />
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('inventory.note') }}</flux:label>
                                <flux:textarea wire:model="movementForm.note" rows="2" />
                                <flux:error name="movementForm.note" />
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('inventory.occurred_at') }}</flux:label>
                                <flux:input type="datetime-local" wire:model.live="movementForm.occurred_at"
                                    required />
                                <flux:error name="movementForm.occurred_at" />
                            </flux:field>
                            <div class="sm:col-span-2 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                <flux:text variant="muted">{{ __('inventory.projected_quantity') }}</flux:text>
                                <flux:text class="font-mono text-xl">{{ $this->projectedQuantity() }}</flux:text>
                            </div>
                        </form>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex justify-end gap-2">
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="saveMovement">
                                {{ __('inventory.record_movement') }}
                            </flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>
</div>

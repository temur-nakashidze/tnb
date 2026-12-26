<?php

use App\Models\Service as ServiceModel;
use App\Livewire\Forms\ServiceEntryForm;
use App\Models\Product;
use App\Queries\Services\ServiceQuery;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public string $search = '';
    public string $statusFilter = 'all';
    public ?int $categoryFilter = null;
    public array $services = [];
    public array $categories = [];
    public array $products = [];
    public bool $showServiceModal = false;
    public bool $showCategoryModal = false;
    #[Locked]
    public ?int $editingServiceId = null;
    #[Locked]
    public ?int $editingCategoryId = null;
    public ServiceEntryForm $serviceForm;
    public array $categoryForm = [
        'name' => '',
        'position' => '0',
        'is_active' => true,
    ];

    public function addMaterialRow(): void
    {
        $this->serviceForm->materials[] = [
            'product_id' => null,
            'default_quantity' => '1',
        ];
    }

    public function removeMaterialRow(int $index): void
    {
        unset($this->serviceForm->materials[$index]);
        $this->serviceForm->materials = array_values($this->serviceForm->materials);
    }

    public function mount(): void
    {
        $this->loadRecords();

        $validated = validator(
            ['edit' => request()->query('edit')],
            [
                'edit' => ['nullable', 'integer', 'exists:services,id'],
            ],
        )->validate();

        if (isset($validated['edit'])) {
            $this->openServiceModal((int) $validated['edit']);
        }
    }

    public function updatedSearch(): void
    {
        $this->loadRecords();
    }

    public function updatedStatusFilter(): void
    {
        $this->loadRecords();
    }

    public function updatedCategoryFilter(): void
    {
        $this->loadRecords();
    }

    public function loadRecords(): void
    {
        $this->services = app(ServiceQuery::class)
            ->getPaginated($this->search ?: null, $this->statusFilter, $this->categoryFilter)
            ->map(
                fn(ServiceModel $service): array => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'service_category_id' => $service->service_category_id,
                    'category_name' => $service->category?->name,
                    'default_price' => $service->default_price->amount(),
                    'default_duration_min' => $service->default_duration_min,
                    'is_active' => $service->is_active,
                ],
            )
            ->all();
        $serviceQuery = app(ServiceQuery::class);
        $this->categories = $serviceQuery->categories()->all();
        $this->products = $serviceQuery
            ->activeProducts()
            ->map(
                fn(Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit === 'custom' ? ($product->custom_unit ?: 'custom') : $product->unit,
                ],
            )
            ->all();
    }

    public function openServiceModal(?int $serviceId = null): void
    {
        $this->editingServiceId = $serviceId;
        $this->resetValidation();

        if ($serviceId) {
            $service = app(ServiceQuery::class)->findWithMaterials($serviceId);
            $this->serviceForm->fill([
                'service_category_id' => $service->service_category_id,
                'name' => $service->name,
                'description' => $service->description ?? '',
                'default_price' => $service->default_price->amount(),
                'default_duration_min' => (string) $service->default_duration_min,
                'is_active' => $service->is_active,
                'internal_notes' => $service->internal_notes ?? '',
                'materials' => $service->materials
                    ->map(
                        fn($material): array => [
                            'product_id' => $material->product_id,
                            'default_quantity' => $material->default_quantity,
                        ],
                    )
                    ->all(),
            ]);
        } else {
            $this->serviceForm->reset();
        }

        $this->showServiceModal = true;
    }

    public function saveService(): void
    {
        $validated = $this->serviceForm->validate();
        $serviceData = Arr::except($validated, ['materials']);

        if ($this->editingServiceId) {
            $service = app(ServiceQuery::class)->find($this->editingServiceId);
            app(\App\Actions\Services\UpdateService::class)->handle($service, $serviceData);
            app(\App\Actions\Services\UpdateServiceMaterials::class)->handle($service, $validated['materials']);
            $message = __('services.service_updated');
        } else {
            $service = app(\App\Actions\Services\CreateService::class)->handle($serviceData);
            app(\App\Actions\Services\UpdateServiceMaterials::class)->handle($service, $validated['materials']);
            $message = __('services.service_created');
        }

        $this->showServiceModal = false;
        $this->loadRecords();
        $this->dispatch('notify', message: $message);
    }

    public function setServiceActive(int $serviceId, bool $active): void
    {
        app(\App\Actions\Services\SetServiceActive::class)->handle(app(ServiceQuery::class)->find($serviceId), $active);
        $this->loadRecords();
        $this->dispatch('notify', message: $active ? __('services.service_activated') : __('services.service_deactivated'));
    }

    public function openCategoryModal(?int $categoryId = null): void
    {
        $this->editingCategoryId = $categoryId;
        $this->resetValidation();

        if ($categoryId) {
            $category = app(ServiceQuery::class)->findCategory($categoryId);
            $this->categoryForm = [
                'name' => $category->name,
                'position' => (string) $category->position,
                'is_active' => $category->is_active,
            ];
        } else {
            $this->categoryForm = [
                'name' => '',
                'position' => '0',
                'is_active' => true,
            ];
        }

        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $this->validate([
            'categoryForm.name' => ['required', 'string', 'max:255'],
            'categoryForm.position' => ['required', 'integer', 'min:0'],
            'categoryForm.is_active' => ['required', 'boolean'],
        ]);

        if ($this->editingCategoryId) {
            app(\App\Actions\Services\UpdateServiceCategory::class)->handle(app(ServiceQuery::class)->findCategory($this->editingCategoryId), $this->categoryForm);
            $message = __('services.category_updated');
        } else {
            app(\App\Actions\Services\CreateServiceCategory::class)->handle($this->categoryForm);
            $message = __('services.category_created');
        }

        $this->showCategoryModal = false;
        $this->loadRecords();
        $this->dispatch('notify', message: $message);
    }
};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('services.title') }}">
        <x-slot:actions>
            <flux:button wire:click="openCategoryModal">{{ __('services.manage_categories') }}</flux:button>
            <flux:button variant="primary" icon="plus" wire:click="openServiceModal">{{ __('services.add_service') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-4">
        <div class="flex items-center gap-2 flex-wrap">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                placeholder="{{ __('services.search_services') }}" class="max-w-md" />
            <flux:select wire:model.live="statusFilter" class="w-40">
                <flux:select.option value="all">{{ __('services.status_all') }}</flux:select.option>
                <flux:select.option value="active">{{ __('services.active') }}</flux:select.option>
                <flux:select.option value="inactive">{{ __('services.inactive') }}</flux:select.option>
            </flux:select>
            <flux:select wire:model.live="categoryFilter" class="w-48">
                <flux:select.option value="">{{ __('services.category_all') }}</flux:select.option>
                @foreach ($categories as $category)
                    <flux:select.option wire:key="service-category-filter-{{ $category->id }}"
                        value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('services.service_name') }}</flux:table.column>
                    <flux:table.column>{{ __('services.category') }}</flux:table.column>
                    <flux:table.column>{{ __('services.default_price') }}</flux:table.column>
                    <flux:table.column>{{ __('services.default_duration') }}</flux:table.column>
                    <flux:table.column>{{ __('services.status') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($services as $service)
                        <flux:table.row wire:key="service-{{ $service['id'] }}">
                            <flux:table.cell class="py-4" variant="strong">{{ $service['name'] }}</flux:table.cell>
                            <flux:table.cell>{{ $service['category_name'] ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="font-mono" variant="strong">€{{ $service['default_price'] }}
                            </flux:table.cell>
                            <flux:table.cell class="font-mono">{{ $service['default_duration_min'] }} min
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="{{ $service['is_active'] ? 'green' : 'gray' }}">
                                    {{ $service['is_active'] ? __('services.active') : __('services.inactive') }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:dropdown>
                                    <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                    <flux:menu>
                                        <flux:menu.item :href="route('services.show', $service['id'])" icon="eye">{{ __('services.view') }}
                                        </flux:menu.item>
                                        <flux:menu.item icon="pencil-square"
                                            wire:click="openServiceModal({{ $service['id'] }})">
                                            {{ __('services.edit') }}</flux:menu.item>
                                        @if ($service['is_active'])
                                            <flux:menu.item icon="pause"
                                                wire:click="setServiceActive({{ $service['id'] }}, false)">
                                                {{ __('services.deactivate') }}</flux:menu.item>
                                        @else
                                            <flux:menu.item icon="play"
                                                wire:click="setServiceActive({{ $service['id'] }}, true)">
                                                {{ __('services.activate') }}</flux:menu.item>
                                        @endif
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-8 text-center">
                                <flux:text variant="muted">{{ __('services.no_services') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>

            </flux:table>
        </flux:card>
    </div>

    <flux:modal wire:model="showServiceModal" name="service-form" variant="bare" class="md:w-xl">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>
                            {{ $editingServiceId ? __('services.edit_service') : __('services.add_service') }}
                        </flux:card.heading>
                    </flux:card.header>
                    <flux:card.body>
                        <form wire:submit="saveService" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('services.service_name') }}</flux:label>
                                <flux:input wire:model="serviceForm.name" required />
                                <flux:error name="serviceForm.name" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('services.category') }}</flux:label>
                                <flux:select wire:model="serviceForm.service_category_id">
                                    <flux:select.option value="">{{ __('services.category_none') }}
                                    </flux:select.option>
                                    @foreach ($categories as $category)
                                        <flux:select.option wire:key="service-category-option-{{ $category->id }}"
                                            value="{{ $category->id }}">{{ $category->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="serviceForm.service_category_id" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('services.status') }}</flux:label>
                                <flux:toggle wire:model="serviceForm.is_active">{{ __('services.active') }}
                                </flux:toggle>
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('services.default_price') }} (€)</flux:label>
                                <flux:input type="number" min="0" step="0.01"
                                    wire:model="serviceForm.default_price" required />
                                <flux:error name="serviceForm.default_price" />
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('services.default_duration') }} (min)</flux:label>
                                <flux:input type="number" min="0" step="1"
                                    wire:model="serviceForm.default_duration_min" required />
                                <flux:error name="serviceForm.default_duration_min" />
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('services.description') }}</flux:label>
                                <flux:textarea wire:model="serviceForm.description" rows="2" />
                                <flux:error name="serviceForm.description" />
                            </flux:field>
                            <flux:field class="sm:col-span-2">
                                <flux:label>{{ __('services.internal_notes') }}</flux:label>
                                <flux:textarea wire:model="serviceForm.internal_notes" rows="3" />
                                <flux:error name="serviceForm.internal_notes" />
                            </flux:field>
                            <div class="sm:col-span-2 space-y-3">
                                <flux:heading size="sm">{{ __('services.default_materials') }}</flux:heading>
                                @foreach ($serviceForm->materials as $index => $row)
                                    <div class="grid grid-cols-12 gap-3 items-end"
                                        wire:key="material-row-{{ $index }}">
                                        <flux:field class="col-span-7">
                                            <flux:label>{{ __('services.product') }}</flux:label>
                                            <flux:select
                                                wire:model="serviceForm.materials.{{ $index }}.product_id">
                                                <flux:select.option value="">{{ __('services.select_product') }}
                                                </flux:select.option>
                                                @foreach ($products as $product)
                                                    <flux:select.option
                                                        wire:key="service-material-product-{{ $product['id'] }}"
                                                        value="{{ $product['id'] }}">{{ $product['name'] }}
                                                    </flux:select.option>
                                                @endforeach
                                            </flux:select>
                                            <flux:error name="serviceForm.materials.{{ $index }}.product_id" />
                                        </flux:field>
                                        <flux:field class="col-span-4">
                                            <flux:label>{{ __('services.quantity') }}</flux:label>
                                            <flux:input type="number" min="0.001" step="0.001"
                                                wire:model="serviceForm.materials.{{ $index }}.default_quantity" />
                                            <flux:error
                                                name="serviceForm.materials.{{ $index }}.default_quantity" />
                                        </flux:field>
                                        <flux:button class="col-span-1" icon="trash" variant="ghost" color="red"
                                            wire:click="removeMaterialRow({{ $index }})" />
                                    </div>
                                @endforeach
                                <flux:button icon="plus" wire:click="addMaterialRow">
                                    {{ __('services.add_material') }}</flux:button>
                            </div>
                        </form>
                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex justify-end gap-2">
                            <flux:modal.close>
                                <flux:button>{{ __('common.cancel') }}</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary" wire:click="saveService">{{ __('common.save') }}
                            </flux:button>
                        </div>
                    </flux:card.footer>
                </flux:card>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showCategoryModal" name="service-category-form" variant="bare" class="max-w-md">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft">
                    <flux:card.header>
                        <flux:card.heading>
                            {{ $editingCategoryId ? __('services.edit_category') : __('services.manage_categories') }}
                        </flux:card.heading>
                    </flux:card.header>
                    <flux:card.body class="space-y-4">
                        <flux:field>
                            <flux:label>{{ __('services.category_name') }}</flux:label>
                            <flux:input wire:model="categoryForm.name" required />
                            <flux:error name="categoryForm.name" />
                        </flux:field>
                        <flux:field>
                            <flux:label>{{ __('services.position') }}</flux:label>
                            <flux:input type="number" min="0" wire:model="categoryForm.position" />
                            <flux:error name="categoryForm.position" />
                        </flux:field>
                        <flux:toggle wire:model="categoryForm.is_active">{{ __('services.active') }}</flux:toggle>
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
</div>

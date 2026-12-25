<?php

use App\Models\Supplier;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

new class extends Component
{
    public string $search = '';
    public bool $showSupplierModal = false;
    public bool $confirmSupplierDelete = false;
    #[Locked]
    public ?int $editingSupplierId = null;
    #[Locked]
    public ?int $supplierToDelete = null;
    public array $supplierForm = [
        'name' => '',
        'contact_person' => '',
        'phone' => '',
        'email' => '',
        'address' => '',
        'notes' => '',
        'is_active' => true,
    ];

    public function updatedSearch(): void
    {
        unset($this->suppliers);
    }

    #[Computed]
    public function suppliers()
    {
        return app(\App\Queries\Purchases\SupplierQuery::class)->getAll($this->search ?: null);
    }

    public function openSupplierModal(?int $supplierId = null): void
    {
        $this->resetValidation();
        $this->editingSupplierId = $supplierId;

        if ($supplierId) {
            $supplier = Supplier::findOrFail($supplierId);
            $this->supplierForm = [
                'name' => $supplier->name,
                'contact_person' => $supplier->contact_person ?? '',
                'phone' => $supplier->phone ?? '',
                'email' => $supplier->email ?? '',
                'address' => $supplier->address ?? '',
                'notes' => $supplier->notes ?? '',
                'is_active' => $supplier->is_active,
            ];
        } else {
            $this->supplierForm = [
                'name' => '',
                'contact_person' => '',
                'phone' => '',
                'email' => '',
                'address' => '',
                'notes' => '',
                'is_active' => true,
            ];
        }

        $this->showSupplierModal = true;
    }

    public function saveSupplier(): void
    {
        $this->validate([
            'supplierForm.name' => ['required', 'string', 'max:255'],
            'supplierForm.contact_person' => ['nullable', 'string', 'max:255'],
            'supplierForm.phone' => ['nullable', 'string', 'max:50'],
            'supplierForm.email' => ['nullable', 'email', 'max:255'],
            'supplierForm.address' => ['nullable', 'string'],
            'supplierForm.notes' => ['nullable', 'string'],
            'supplierForm.is_active' => ['required', 'boolean'],
        ]);

        if ($this->editingSupplierId) {
            app(\App\Actions\Purchases\UpdateSupplier::class)->handle(
                Supplier::findOrFail($this->editingSupplierId),
                $this->supplierForm,
            );
            $message = __('purchases.supplier_updated');
        } else {
            app(\App\Actions\Purchases\CreateSupplier::class)->handle($this->supplierForm);
            $message = __('purchases.supplier_created');
        }

        $this->showSupplierModal = false;
        $this->editingSupplierId = null;
        unset($this->suppliers);
        $this->dispatch('notify', message: $message);
    }

    public function confirmSupplierDelete(int $supplierId): void
    {
        $this->supplierToDelete = $supplierId;
        $this->confirmSupplierDelete = true;
    }

    public function deleteSupplier(): void
    {
        if (! $this->supplierToDelete) {
            return;
        }

        app(\App\Actions\Purchases\DeleteSupplier::class)->handle(
            Supplier::findOrFail($this->supplierToDelete),
        );

        $this->confirmSupplierDelete = false;
        $this->supplierToDelete = null;
        unset($this->suppliers);
        $this->dispatch('notify', message: __('purchases.supplier_deleted'));
    }

};
?>

<div class="space-y-8">
    <x-page-header title="{{ __('purchases.suppliers') }}">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus" wire:click="openSupplierModal">
                {{ __('purchases.add_supplier') }}
            </flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-4">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="{{ __('purchases.search_suppliers') }}" class="max-w-md" />

        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('purchases.supplier') }}</flux:table.column>
                    <flux:table.column>{{ __('purchases.contact_person') }}</flux:table.column>
                    <flux:table.column>{{ __('purchases.phone') }}</flux:table.column>
                    <flux:table.column>{{ __('purchases.email') }}</flux:table.column>
                    <flux:table.column>{{ __('purchases.status') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->suppliers as $supplier)
                        <flux:table.row wire:key="supplier-{{ $supplier->id }}">
                            <flux:table.cell class="py-4" variant="strong">
                                {{ $supplier->name }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $supplier->contact_person ?: '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $supplier->phone ?: '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $supplier->email ?: '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" color="{{ $supplier->is_active ? 'green' : 'gray' }}">
                                    {{ $supplier->is_active ? __('purchases.active') : __('purchases.inactive') }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:dropdown>
                                    <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                    <flux:menu>
                                        <flux:menu.item icon="pencil-square" wire:click="openSupplierModal({{ $supplier->id }})">{{ __('purchases.edit_supplier') }}</flux:menu.item>
                                        <flux:menu.separator />
                                        <flux:menu.item icon="trash" color="red" wire:click="confirmSupplierDelete({{ $supplier->id }})">{{ __('purchases.delete_supplier') }}</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-8 text-center">
                                <flux:text variant="muted">{{ __('purchases.no_suppliers') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>

    <flux:modal wire:model="showSupplierModal" name="supplier-form" variant="bare" class="md:w-xl">
        <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
            <flux:card.header>
                <flux:card.heading>{{ $editingSupplierId ? __('purchases.edit_supplier') : __('purchases.add_supplier') }}</flux:card.heading>
            </flux:card.header>
            <flux:card.body>
                <form wire:submit="saveSupplier" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <flux:field class="sm:col-span-2">
                        <flux:label>{{ __('purchases.supplier') }}</flux:label>
                        <flux:input wire:model="supplierForm.name" required />
                        <flux:error name="supplierForm.name" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('purchases.contact_person') }}</flux:label>
                        <flux:input wire:model="supplierForm.contact_person" />
                        <flux:error name="supplierForm.contact_person" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('purchases.phone') }}</flux:label>
                        <flux:input wire:model="supplierForm.phone" />
                        <flux:error name="supplierForm.phone" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('purchases.email') }}</flux:label>
                        <flux:input type="email" wire:model="supplierForm.email" />
                        <flux:error name="supplierForm.email" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('purchases.status') }}</flux:label>
                        <flux:toggle wire:model="supplierForm.is_active">{{ __('purchases.active') }}</flux:toggle>
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label>{{ __('purchases.address') }}</flux:label>
                        <flux:textarea wire:model="supplierForm.address" rows="2" />
                        <flux:error name="supplierForm.address" />
                    </flux:field>
                    <flux:field class="sm:col-span-2">
                        <flux:label>{{ __('purchases.notes') }}</flux:label>
                        <flux:textarea wire:model="supplierForm.notes" rows="3" />
                        <flux:error name="supplierForm.notes" />
                    </flux:field>
                </form>
            </flux:card.body>
            <flux:card.footer>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button>{{ __('common.cancel') }}</flux:button></flux:modal.close>
                    <flux:button variant="primary" wire:click="saveSupplier">{{ __('common.save') }}</flux:button>
                </div>
            </flux:card.footer>
        </flux:card>
    </flux:modal>

    <flux:modal wire:model="confirmSupplierDelete" name="delete-supplier-confirm" variant="bare" class="max-w-md">
        <div class="space-y-6 p-6">
            <flux:heading size="lg">{{ __('purchases.delete_supplier') }}</flux:heading>
            <flux:text>{{ __('purchases.confirm_delete_supplier') }}</flux:text>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('confirmSupplierDelete', false)">{{ __('common.cancel') }}</flux:button>
                <flux:button variant="danger" wire:click="deleteSupplier">{{ __('purchases.delete_supplier') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>

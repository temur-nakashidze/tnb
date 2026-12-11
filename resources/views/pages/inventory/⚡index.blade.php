<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Inventory">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus">Add product</flux:button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="25">
            <x-slot:title>
                <flux:text>Products</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="2">
            <x-slot:title>
                <flux:text>Low-stock</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="1130$">
            <x-slot:title>
                <flux:text>Est. stock value</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">Charge minus materials
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>
    </div>

    <div>
        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>Product</flux:table.column>
                    <flux:table.column>Current qty</flux:table.column>
                    <flux:table.column>Min threshold</flux:table.column>
                    <flux:table.column>Est. unit cost</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    <flux:table.row>
                        <flux:table.cell class="py-4" variant="strong">Botox vial (50U)</flux:table.cell>
                        <flux:table.cell>3 vials</flux:table.cell>
                        <flux:table.cell class="font-mono" variant="strong">1 vial</flux:table.cell>
                        <flux:table.cell class="font-mono">125$</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:dropdown>
                                <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                <flux:menu>
                                    <flux:menu.item :href="route('inventory.show')" icon="eye">view</flux:menu.item>
                                    <flux:menu.item icon="pencil-square">edit</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>

                    <flux:table.row>
                        <flux:table.cell class="py-4" variant="strong">Filler Revolax Deep (pcs)</flux:table.cell>
                        <flux:table.cell>2 pcs</flux:table.cell>
                        <flux:table.cell class="font-mono" variant="strong">
                            <flux:text color="amber">2 pcs</flux:text>
                        </flux:table.cell>
                        <flux:table.cell class="font-mono">125$</flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:dropdown>
                                <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                <flux:menu>
                                    <flux:menu.item :href="route('inventory.show')" icon="eye">view</flux:menu.item>
                                    <flux:menu.item icon="pencil-square">edit</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>
</div>

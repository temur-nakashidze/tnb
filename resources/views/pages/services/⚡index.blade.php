<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Services">
        <x-slot:actions>
            <flux:button>Manage Categories</flux:button>
            <flux:button variant="primary" icon="plus">Add service</flux:button>
        </x-slot:actions>
    </x-page-header>


    <div>
        <div class="flex items-center gap-2 mb-4">
            <flux:button variant="ghost">All</flux:button>
            <flux:checkbox.group wire:model="categories" variant="buttons">
                <flux:checkbox value="botox" label="Botox" />
                <flux:checkbox value="filler" label="Filler" />
                <flux:checkbox value="mesotherapie" label="mesoterapie" />
            </flux:checkbox.group>

        </div>
        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>Service name</flux:table.column>
                    <flux:table.column>Category</flux:table.column>
                    <flux:table.column>Default price</flux:table.column>
                    <flux:table.column>Duration</flux:table.column>
                    <flux:table.column>Default materials</flux:table.column>
                    <flux:table.column>Completed</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    <flux:table.row>
                        <flux:table.cell class="py-4" variant="strong">Lip Filler</flux:table.cell>
                        <flux:table.cell>Fillers</flux:table.cell>
                        <flux:table.cell class="font-mono" variant="strong">170$</flux:table.cell>
                        <flux:table.cell class="font-mono">45 min</flux:table.cell>
                        <flux:table.cell class="font-mono"> 4 items </flux:table.cell>
                        <flux:table.cell class="font-mono"> 4 times </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:dropdown>
                                <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                <flux:menu>
                                    <flux:menu.item :href="route('services.show')" icon="eye">view</flux:menu.item>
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

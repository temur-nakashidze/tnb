<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Lip Filler" subtitle="fillers">
        <x-slot:actions>
            <flux:button variant="primary" icon="pencil-square">Edit service</flux:button>
        </x-slot:actions>
    </x-page-header>
    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="160$">
            <x-slot:title>
                <flux:text> Default charge</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted" class="flex">
                    45min dsadsa
                    <flux:icon name="dot-ph" variant="bold" />
                    Price snapshot
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="60$">
            <x-slot:title>
                <flux:text> Required materials</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">4 items planned
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="110$">
            <x-slot:title>
                <flux:text>Net income</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">Charge minus materials
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="60$">
            <x-slot:title>
                <flux:text>Total income</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">100 completed procedures</flux:text>
            </x-slot:subtitle>
        </x-info-card>

    </div>

    <div class="grid grid-cols-9 gap-6 items-start">
        <flux:card variant="soft" body="inset" class="col-span-6">
            <flux:card.heading>
                <flux:card.header>Required Materials</flux:card.header>
            </flux:card.heading>
            <flux:card.body>
                <flux:table bleed>
                    <flux:table.columns>
                        <flux:table.column>Product</flux:table.column>
                        <flux:table.column>Qty</flux:table.column>
                        <flux:table.column>Est. cost</flux:table.column>
                        <flux:table.column align="end">Stock</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4">Revolax Deep</flux:table.cell>
                            <flux:table.cell class="font-mono">1 pc</flux:table.cell>
                            <flux:table.cell class="font-mono">43$</flux:table.cell>
                            <flux:table.cell class="font-mono" align="end" variant="strong">12 pc</flux:table.cell>
                        </flux:table.row>

                        <flux:table.row>
                            <flux:table.cell class="py-4">Revolax SubQ</flux:table.cell>
                            <flux:table.cell class="font-mono">1 pc</flux:table.cell>
                            <flux:table.cell class="font-mono">43$</flux:table.cell>
                            <flux:table.cell class="font-mono text-amber-600!" align="end" variant="strong">2 pc
                            </flux:table.cell>
                        </flux:table.row>

                    </flux:table.rows>

                </flux:table>
            </flux:card.body>
            <flux:card.footer class="flex gap-4">
                <flux:text size="lg" variant="muted">Total planned cost</flux:text>
                <flux:text size="xl" variant="strong" class="font-medium font-mono">67$</flux:text>
            </flux:card.footer>
        </flux:card>

        <flux:card variant="soft" body="inset" class="col-span-3">
            <flux:card.header>
                <flux:card.heading>Before & after photos</flux:card.heading>
                <flux:card.actions>
                    <flux:button>Attach photo</flux:button>
                </flux:card.actions>
            </flux:card.header>

            <flux:item.group class="rounded-lg">
                <flux:item>
                    <div class="flex">
                        <div class="w-12 h-12">
                            <img src="https://placehold.co/200x200/png" alt="A misty forest path"
                                class="block aspect-square w-full object-cover">
                        </div>
                        <div class="w-12 h-12">
                            <img src="https://placehold.co/200x200/png" alt="A misty forest path"
                                class="block object-cover">
                        </div>
                    </div>
                </flux:item>
                <flux:item></flux:item>
            </flux:item.group>

        </flux:card>
    </div>
</div>

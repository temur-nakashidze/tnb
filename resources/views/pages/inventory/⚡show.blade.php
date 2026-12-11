<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <x-page-header title="Revolax deep" subtitle="Filler">
        <x-slot:actions>
            <flux:button icon="pencil-square">Record purchase</flux:button>
            <flux:button variant="primary" icon="faders-ph">Adjust stock</flux:button>
        </x-slot:actions>
    </x-page-header>
    <div class="grid grid-cols-4 gap-6">
        <x-info-card value="160$">
            <x-slot:title>
                <flux:text>Current quantity</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted" class="flex">
                    Min threshold: 2 vials
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="60$">
            <x-slot:title>
                <flux:text>Est unit cost</flux:text>
            </x-slot:title>
        </x-info-card>

        <x-info-card value="110$">
            <x-slot:title>
                <flux:text>Used (period)</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text variant="muted">Across 10 appointments</flux:text>
            </x-slot:subtitle>
        </x-info-card>

        <x-info-card value="60$">
            <x-slot:title>
                <flux:text>Last purchase</flux:text>
            </x-slot:title>
            <x-slot:subtitle>
                <flux:text class="flex" variant="muted">
                    Suplier A
                    <flux:icon name="dot-ph" variant="bold" />
                    6 vials (650$)
                </flux:text>
            </x-slot:subtitle>
        </x-info-card>

    </div>

    <div class="grid grid-cols-9 gap-6 items-start">
        <flux:card variant="filled" body="inset" class="col-span-6">
            <flux:card.header>
                <flux:card.heading>Stock movement ledger</flux:card.heading>
                <flux:card.subheading variant="muted">Complete audit history of deductions, purchases and ajustments
                </flux:card.subheading>
            </flux:card.header>
            <flux:card.body>
                <flux:table bleed>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Movement</flux:table.column>
                        <flux:table.column>Change</flux:table.column>
                        <flux:table.column align="end">Balance</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="py-4 font-mono">03 Dec 2025</flux:table.cell>
                            <flux:table.cell variant="strong">
                                Service completion
                                <flux:text class="flex items-center" size="sm" variant="muted">Mariam K.
                                    <flux:icon name="dot-ph" class="-mx-1.5" />
                                    Forehead botox
                                </flux:text>
                            </flux:table.cell>
                            <flux:table.cell class="font-mono">-1 pcs</flux:table.cell>
                            <flux:table.cell class="font-mono" align="end" variant="strong">2</flux:table.cell>
                        </flux:table.row>
                    </flux:table.rows>

                </flux:table>
            </flux:card.body>
        </flux:card>
        <div class="space-y-6 col-span-3">
            <flux:card variant="filled" body="inset">
                <flux:card.header>
                    <flux:card.heading>Product details</flux:card.heading>
                </flux:card.header>

                <flux:item.group class="rounded-lg">
                    <flux:item>
                        <flux:item.subheading>unit</flux:item.subheading>
                        <flux:item.actions>
                            <flux:text variant="strong"> Vial (50U)</flux:text>
                        </flux:item.actions>
                    </flux:item>
                    <flux:item>
                        <flux:item.subheading>Minimum threshold</flux:item.subheading>
                        <flux:item.actions>
                            <flux:text variant="strong"> 3 vials</flux:text>
                        </flux:item.actions>
                    </flux:item>
                    <flux:item>
                        <flux:item.subheading>Primary supplier</flux:item.subheading>
                        <flux:item.actions>
                            <flux:text variant="strong">Jolifill</flux:text>
                        </flux:item.actions>
                    </flux:item>
                </flux:item.group>

            </flux:card>
            <flux:card variant="filled" body="inset">
                <flux:card.header>
                    <flux:card.heading>Used in services</flux:card.heading>
                </flux:card.header>

                <flux:item.group class="rounded-lg">
                    <flux:item>
                        <flux:item.heading size="sm">Forehead botox</flux:item.heading>
                        <flux:item.subheading>100$</flux:item.subheading>
                        <flux:item.actions>
                            <flux:text variant="strong">20U</flux:text>
                        </flux:item.actions>
                    </flux:item>
                    <flux:item>
                        <flux:item.heading size="sm">Forehead botox</flux:item.heading>
                        <flux:item.subheading>100$</flux:item.subheading>
                        <flux:item.actions>
                            <flux:text variant="strong">20U</flux:text>
                        </flux:item.actions>
                    </flux:item>
                </flux:item.group>

            </flux:card>
        </div>
    </div>
</div>

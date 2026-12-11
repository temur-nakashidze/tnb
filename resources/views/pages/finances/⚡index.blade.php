<?php

use Livewire\Component;

new class extends Component
{
    public string $tab = 'overview';
};
?>

<div class="space-y-8">
    <x-page-header>
        <x-slot:title>
            <div class="flex items-center gap-4">
                Finances
                <flux:radio.group size="sm" variant="segmented" wire:model.live="tab">
                    <flux:radio value="overview" label="Overview" checked></flux:radio>
                    <flux:radio value="ledger" label="Ledger"></flux:radio>
                </flux:radio.group>
            </div>
        </x-slot:title>
        <x-slot:actions>
            <flux:select>
                <flux:select.option>This month</flux:select.option>
                <flux:select.option>Last 3 months</flux:select.option>
                <flux:select.option>Custom range</flux:select.option>
            </flux:select>
            <flux:button variant="primary" icon="plus">Add expanse</flux:button>
        </x-slot:actions>
    </x-page-header>
    @if ($tab == 'ledger')
        <div class="flex items-start gap-2">
            <flux:select class="max-w-44">
                <flux:select.option>All types</flux:select.option>
                <flux:select.option>Client payment +</flux:select.option>
                <flux:select.option>Client deposit +</flux:select.option>
                <flux:select.option>Tip +</flux:select.option>
                <flux:select.option>Refund - </flux:select.option>
                <flux:select.option>Suplier paiment - </flux:select.option>
                <flux:select.option>Operating expanse - </flux:select.option>
            </flux:select>
        </div>

        <div class="grid grid-cols-3 gap-6">
            <x-info-card value="+460$">
                <x-slot:title>
                    <flux:text>Money in</flux:text>
                </x-slot:title>
                <x-slot:subtitle>
                    <flux:text variant="muted">
                        payments, deposits & tips
                    </flux:text>
                </x-slot:subtitle>
            </x-info-card>

            <x-info-card value="60$">
                <x-slot:title>
                    <flux:text>Money out</flux:text>
                </x-slot:title>
                <x-slot:subtitle>
                    <flux:text variant="muted">
                        Suppliers, operating & refunds
                    </flux:text>
                </x-slot:subtitle>
            </x-info-card>

            <x-info-card value="110$">
                <x-slot:title>
                    <flux:text>Net cash</flux:text>
                </x-slot:title>
                <x-slot:subtitle>
                    <flux:text variant="muted">For selected filters</flux:text>
                </x-slot:subtitle>
            </x-info-card>
        </div>
        <flux:card>
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Transaction type</flux:table.column>
                    <flux:table.column>Related record</flux:table.column>
                    <flux:table.column>Description</flux:table.column>
                    <flux:table.column align="end">Amount</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    <flux:table.row>
                        <flux:table.cell class="py-4">12 Sep 2025</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge rounded size="sm" color="green">Client payment</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell variant="strong">Anna M. (#APT-102)</flux:table.cell>
                        <flux:table.cell>Cash full payment</flux:table.cell>
                        <flux:table.cell class="font-mono" align="end">
                            <flux:text>+ 150$</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                </flux:table.rows>

            </flux:table>
        </flux:card>
</div>
@endif

@if ($tab == 'overview')
    <div class="space-y-8" wire:transition>
        <div class="grid grid-cols-2 gap-8">
            <flux:card>
                <flux:card.header>
                    <flux:card.heading>Cash flow</flux:card.heading>
                    <flux:card.subheading>Net + 2500.00 this month</flux:card.subheading>
                </flux:card.header>
                <flux:card.body>
                    {{-- Chart here --}}
                </flux:card.body>
            </flux:card>


            <flux:card>
                <flux:card.header>
                    <flux:card.heading>Top services by margin</flux:card.heading>
                    <flux:card.subheading>this month</flux:card.subheading>
                </flux:card.header>
                <flux:card.body>
                    {{-- Chart here --}}
                </flux:card.body>
                <flux:card.footer>
                    <flux:text variant="muted" class="flex items-center"> 13 procedures completed
                        <flux:icon name="dot-ph" class="-mx-1" /> $30000 charged total
                    </flux:text>
                </flux:card.footer>
            </flux:card>
        </div>
    </div>
@endif
</div>

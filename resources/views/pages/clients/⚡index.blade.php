<?php

use Livewire\Component;

new class extends Component
{
    public bool $pinging = false;

    public function donePinging()
    {
        $this->pinging = false;
    }
};
?>

<div class="space-y-8">
    <x-page-header title="Clients">
        <x-slot:actions>
            <flux:toggle icon="megaphone" wire:model.live="pinging" label="Ping clients" />
            <flux:button variant="primary" icon="user-plus-ph">Add client</flux:button>
        </x-slot:actions>
    </x-page-header>
    <div class="space-y-6">


        {{-- Toolbar --}}
        <div class="flex items-center gap-2">
            <flux:input icon="magnifying-glass" placeholder="Search clients by name or phone" class="max-w-md" />
            <flux:spacer />
            <flux:toggle icon="receipt-x-ph">Who ows me (350$)</flux:toggle>
            <flux:select class="w-40" placeholder="Client status">
                <flux:select.option>All Statuses</flux:select.option>
                <flux:select.option>Vip</flux:select.option>
                <flux:select.option>Regular</flux:select.option>
                <flux:select.option>New</flux:select.option>
                <flux:select.option>Attension</flux:select.option>
            </flux:select>
        </div>
        @if ($pinging)
            <flux:callout wire:transition icon="whatsapp-logo-ph" variant="secondary" inline>
                <flux:callout.heading>Outreach checklist - <flux:text variant="muted">mark clients as you message them
                        on
                        Whatsapp.<span class="font-mono ml-2">0/4 messaged</span></flux:text>
                </flux:callout.heading>
                <x-slot name="actions">
                    <flux:button variant="primary" wire:click="donePinging" :loading="false">Done</flux:button>
                    <flux:button>Reset all</flux:button>
                </x-slot>
            </flux:callout>
        @endif
        <flux:card>
            <flux:table bleed container>
                <flux:table.columns>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Phone</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>Last appointment</flux:table.column>
                    <flux:table.column sortable>Next appointment</flux:table.column>
                    <flux:table.column align="end">Outstanding debt</flux:table.column>
                    <flux:table.column align="end">Aviable credit</flux:table.column>
                    @if ($pinging)
                        <flux:table.column align="center">Messaged</flux:table.column>
                    @endif
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>

                    <flux:table.row>
                        <flux:table.cell class="py-6">Xatuna l.</flux:table.cell>
                        <flux:table.cell class="py-6">
                            <flux:badge color="blue" size="sm">VIP</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>995 558 393232</flux:table.cell>
                        <flux:table.cell>02 Sep 2025</flux:table.cell>
                        <flux:table.cell variant="strong">
                            <flux:button href="#" variant="ghost" size="sm" icon:trailing="arrow-long-right">
                                Today</flux:button>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <flux:text color="amber" class="font-medium">100$</flux:text>
                        </flux:table.cell>
                        <flux:table.cell align="end" class="font-mono">0.00$</flux:table.cell>
                        @if ($pinging)
                            <flux:table.cell align="center">
                                <flux:switch />
                            </flux:table.cell>
                        @endif
                        <flux:table.cell align="end" variant="strong">
                            <flux:dropdown>
                                <flux:button icon="ellipsis-horizontal" variant="filled-bordered" size="sm" />
                                <flux:menu>
                                    <flux:menu.item :href="route('clients.show')" icon="eye">View profile</flux:menu.item>
                                    <flux:menu.item icon="pencil-square">Quick edit</flux:menu.item>
                                </flux:menu>

                            </flux:dropdown>
                        </flux:table.cell>
                    </flux:table.row>

                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>
</div>

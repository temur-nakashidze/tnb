<?php

use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public bool $addingNewClient = false;

    public function toggleNewClient()
    {
        $this->addingNewClient = ! $this->addingNewClient;
    }

    #[On('open-create-appointment')]
    public function open(): void
    {
        $this->modal('create-appointment')->show();
    }
};
?>

<div>

    <flux:modal name="create-appointment" variant="bare" class="md:w-2xl">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>Create appointment</flux:card.heading>
                        <flux:card.subheading>No stock is deducted and no payment is required at booking
                        </flux:card.subheading>
                        <flux:card.actions>
                            <flux:modal.close>
                                <flux:button icon="x-mark" variant="ghost"></flux:button>
                            </flux:modal.close>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:card.body>
                        <div class="space-y-8">
                            <flux:field>
                                <div class="flex items center">

                                    <flux:label badge="Required" badge:size="sm">Client</flux:label>
                                    <flux:spacer />
                                    <flux:button variant="ghost" x-on:click="$wire.toggleNewClient" size="xs">+
                                        Quick add
                                    </flux:button>
                                </div>
                                <flux:select required>
                                    <flux:select.option>Client name</flux:select.option>
                                    <flux:select.option>Client name</flux:select.option>
                                    <flux:select.option>Client name</flux:select.option>
                                </flux:select>
                                <flux:error name="client" />
                                @if ($addingNewClient)
                                    <flux:card wire:transition variant="soft" size="xs">
                                        <flux:card.header>
                                            <flux:card.heading size="sm">New client
                                            </flux:card.heading>
                                            <flux:card.actions>
                                                <flux:button size="xs" variant="subtle"
                                                    x-on:click="$wire.toggleNewClient">Cencel
                                                </flux:button>
                                            </flux:card.actions>
                                        </flux:card.header>
                                        <div class="flex items-center gap-4 ">
                                            <flux:input name="name" size="sm" placeholder="First name lastname"
                                                required>
                                            </flux:input>
                                            <flux:input name="phone" size="sm" placeholder="+995 559 59 995 59"
                                                required>
                                            </flux:input>

                                            <flux:button variant="primary" size="sm">Save & select client
                                            </flux:button>
                                        </div>
                                    </flux:card>
                                @endif
                            </flux:field>
                            <div class="flex items-center gap-4">
                                <flux:field class=" w-full">
                                    <flux:label badge="Required" badge:size="sm">Date</flux:label>
                                    <flux:input type="date" max="2999-12-31" required></flux:input>
                                    <flux:error name="date" />
                                </flux:field>
                                <flux:field class=" w-full">
                                    <flux:label badge="Required" badge:size="sm">Start time</flux:label>
                                    <flux:input type="time" required></flux:input>
                                    <flux:error name="start-time" />
                                </flux:field>
                            </div>


                            <flux:field>
                                <flux:label badge="Required" badge:size="sm">Service</flux:label>
                                <flux:item.group>
                                    <flux:item>
                                        <flux:item.heading size="sm">Service name</flux:item.heading>
                                        <flux:item.subheading class="flex items-center"> 45 min <flux:icon
                                                name="dot-ph" class="-mx-1.5"></flux:icon>
                                            Default $160</flux:item.subheading>
                                        <flux:item.actions>
                                            <flux:button size="sm" color="red" variant="subtle"
                                                icon:trailing="x-mark">
                                                Remove
                                            </flux:button>
                                        </flux:item.actions>
                                    </flux:item>
                                    <flux:item>
                                        <flux:item.heading size="sm">Service name</flux:item.heading>
                                        <flux:item.subheading class="flex items-center"> 45 min <flux:icon
                                                name="dot-ph" class="-mx-1.5"></flux:icon>
                                            Default $160</flux:item.subheading>
                                        <flux:item.actions>
                                            <flux:button size="sm" color="red" variant="subtle"
                                                icon:trailing="x-mark">
                                                Remove
                                            </flux:button>
                                        </flux:item.actions>
                                    </flux:item>
                                </flux:item.group>
                                <div class="w-full border border-dashed border-zinc-800/20 rounded-lg py-3 px-4">
                                    <flux:text variant="muted">No service selected yet. Add at least one service
                                    </flux:text>
                                </div>
                                <div class="flex items-center gap-2">
                                    <flux:select>
                                        <flux:select.option>Service name (category) - 45 min - $150.00
                                        </flux:select.option>
                                        <flux:select.option>Service name (category) - 45 min - $150.00
                                        </flux:select.option>
                                        <flux:select.option>Service name (category) - 45 min - $150.00
                                        </flux:select.option>
                                    </flux:select>
                                    <flux:button size="sm">Cencel</flux:button>
                                    <flux:button variant="primary" size="sm">Add</flux:button>
                                </div>

                                <div>

                                    <flux:button variant="ghost" size="sm">+ Add service</flux:button>
                                </div>
                                <flux:error name="start-time" />
                            </flux:field>

                            <flux:card variant="filled" size="sm">
                                <flux:card.header>
                                    <flux:card.heading>Summary</flux:card.heading>
                                    <flux:card.subheading class="flex items-center">2 services
                                        <flux:icon name="dot-ph" class="-mx-1" /> 1h 30min total
                                    </flux:card.subheading>
                                    <flux:card.actions class="mt-3 mr-3">
                                        <flux:heading size="lg" class="font-mono">$300</flux:heading>
                                    </flux:card.actions>
                                </flux:card.header>
                            </flux:card>
                        </div>

                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex gap-2">
                            <flux:spacer />
                            <flux:button>Cancel</flux:button>
                            <flux:button variant="primary">Save Appointment</flux:button>
                        </div>
                    </flux:card.footer>

                </flux:card>
            </div>
        </div>
    </flux:modal>
</div>

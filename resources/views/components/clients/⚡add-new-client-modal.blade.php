<?php

use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public function mount()
    {
        $this->open();
    }

    #[On('open-add-new-client')]
    public function open(): void
    {
        $this->modal('add-new-client')->show();
    }
};
?>

<div>

    <flux:modal name="add-new-client" variant="bare" class="md:w-lg">
        <div class="bg-zinc-50/30 border border-zinc-900/15 p-2.5 rounded-2xl">
            <div class="bg-zinc-50 rounded-xl ">
                <flux:card body="inset" variant="soft" class="border border-zinc-900/30 shadow-md shadow-zinc-800/5">
                    <flux:card.header>
                        <flux:card.heading>Add new client</flux:card.heading>
                        <flux:card.actions>
                            <flux:modal.close>
                                <flux:button icon="x-mark" variant="ghost"></flux:button>
                            </flux:modal.close>
                        </flux:card.actions>
                    </flux:card.header>
                    <flux:card.body>
                        <div class="space-y-8">
                            <div class="flex items-center gap-4 ">
                                <flux:field class="w-full">
                                    <flux:label>Name *</flux:label>
                                    <flux:input name="name" placeholder="First name lastname" required />
                                    <flux:error name="name" />
                                </flux:field>
                                <flux:field class="w-full">
                                    <flux:label>Phone *</flux:label>
                                    <flux:input name="phone" placeholder="+995 559 59 995 59" required />
                                    <flux:error name="name" />
                                </flux:field>
                            </div>
                            <div class="flex items-center gap-4 ">
                                <flux:field class="w-full">
                                    <flux:label>Email</flux:label>
                                    <flux:input name="name" placeholder="First name lastname" />
                                    <flux:error name="name" />
                                </flux:field>
                                <flux:field class="w-full">
                                    <flux:label>Date of birth</flux:label>
                                    <flux:input type="date" name="phone" />
                                    <flux:error name="date-of-birth" />
                                </flux:field>
                            </div>
                            <flux:field>
                                <flux:label>Note</flux:label>
                                <flux:textarea>

                                </flux:textarea>
                            </flux:field>
                        </div>

                    </flux:card.body>
                    <flux:card.footer>
                        <div class="flex gap-2">
                            <flux:spacer />
                            <flux:modal.close>
                                <flux:button>Cancel</flux:button>
                            </flux:modal.close>
                            <flux:button variant="primary">Save Appointment</flux:button>
                        </div>
                    </flux:card.footer>

                </flux:card>
            </div>
        </div>
    </flux:modal>
</div>

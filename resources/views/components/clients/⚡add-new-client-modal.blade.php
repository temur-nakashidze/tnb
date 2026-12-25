<?php

use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public bool $showQuickAdd = false;

    #[On('open-add-new-client')]
    public function open(): void
    {
        $this->dispatch('open-add-new-client');
    }
}; ?>

<div>
    {{-- This component just dispatches an event to the clients index page --}}
    {{-- The actual modal is in the clients index page --}}
</div>
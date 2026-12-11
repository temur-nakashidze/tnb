<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main inset class="bg-white/60 dark:bg-zinc-900 ml-0!">
        {{ $slot }}
        <livewire:appointments.create-appointment-modal />
        <livewire:clients.add-new-client-modal />
    </flux:main>
</x-layouts::app.sidebar>

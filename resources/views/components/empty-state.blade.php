@props(['icon' => 'inbox', 'title' => 'No data', 'description' => 'There is nothing here yet.', 'action' => null])

<div class="flex flex-col items-center justify-center gap-4 py-12 text-center">
    <flux:icon :name="$icon" class="size-12 text-zinc-400 dark:text-zinc-600" />
    <div class="space-y-1">
        <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">{{ $title }}</flux:heading>
        <flux:text variant="muted" class="max-w-sm">{{ $description }}</flux:text>
    </div>
    @if ($action)
        <div class="mt-2">
            {{ $action }}
        </div>
    @endif
</div>
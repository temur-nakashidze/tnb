@props(['title' => 'Page Title', 'subtitle' => null])
<div class="border-zinc-800/10 -mt-6 flex items-center">
    <div class="flex items-end gap-4">
        <flux:heading size="2xl" variant="muted" class="font-semibold">{{ $title }}</flux:heading>
        @if ($subtitle)
            <flux:heading size="xl" class="font-mono" variant="subtle">{{ $subtitle }}</flux:heading>
        @endif
    </div>
    <flux:spacer />
    @if (isset($actions))
        <div class="flex items-center gap-2">
            {{ $actions }}
        </div>
    @endif

</div>
<div class="-mx-10 -mt-4">
    <flux:separator variant="subtle" />
</div>

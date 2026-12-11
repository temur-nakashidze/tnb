@props([
    'default' => null,
    'vertical' => false,
])

@php
    $classes = [
        'flex flex-col gap-1 rounded-xl bg-zinc-900/2 border  p-1 dark:bg-white/10 [:where(&)]:border-zinc-900/7 dark:[:where(&)]:border-white/7',
        'sm:flex-row' => $vertical,
    ];
@endphp

{{-- Root = outer wrapper (Flux card "inset" look). Owns the active tab. Works with wire:model / x-model thanks to x-modelable. --}}
<div {{ $attributes->class($classes) }} x-data="{ active: @js($default) }" x-modelable="active" x-id="['tabs']"
    x-init="$nextTick(() => { if (!active) active = $el.querySelector('[role=tab]:not([disabled])')?.dataset.tab })">
    {{ $slot }}
</div>

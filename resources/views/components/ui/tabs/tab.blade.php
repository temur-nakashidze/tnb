@props([
    'name',
    'disabled' => false,
])

@php
$classes = [
    'flex items-center gap-2 whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-zinc-500',
    'cursor-not-allowed opacity-50' => $disabled,
];
@endphp

<button
    {{ $attributes->class($classes) }}
    type="button"
    role="tab"
    data-tab="{{ $name }}"
    x-bind:id="$id('tabs', 'tab-' + @js($name))"
    x-bind:aria-controls="$id('tabs', 'panel-' + @js($name))"
    x-bind:aria-selected="active === @js($name) ? 'true' : 'false'"
    x-bind:tabindex="active === @js($name) ? '0' : '-1'"
    x-bind:class="{
        'bg-white text-zinc-800 shadow-xs dark:bg-white/20 dark:text-white': active === @js($name),
        'text-zinc-600 hover:text-zinc-800 dark:text-white/70 dark:hover:text-white': active !== @js($name),
    }"
    x-on:click="active = @js($name)"
    x-on:focus="active = @js($name)"
    @disabled($disabled)
>
    {{ $slot }}
</button>

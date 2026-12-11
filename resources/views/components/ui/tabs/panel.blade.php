@props(['name'])

<div {{ $attributes->class('flex-1 rounded-lg border border-zinc-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-zinc-900') }}
    role="tabpanel" tabindex="0" x-cloak x-show="active === @js($name)"
    x-bind:id="$id('tabs', 'panel-' + @js($name))"
    x-bind:aria-labelledby="$id('tabs', 'tab-' + @js($name))">
    {{ $slot }}
</div>

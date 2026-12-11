@aware(['vertical' => false])

@php
    $classes = [
        'flex items-center gap-1 text-sm p-2',
        'sm:w-36 sm:flex-none sm:flex-col sm:items-stretch' => $vertical,
    ];
@endphp

{{-- Requires the Alpine focus plugin ($focus) for arrow-key navigation. --}}
<div {{ $attributes->class($classes) }} role="tablist" aria-orientation="{{ $vertical ? 'vertical' : 'horizontal' }}"
    x-on:keydown.right.prevent.stop="$focus.wrap().next()" x-on:keydown.left.prevent.stop="$focus.wrap().previous()"
    @if ($vertical) x-on:keydown.down.prevent.stop="$focus.wrap().next()"
        x-on:keydown.up.prevent.stop="$focus.wrap().previous()" @endif
    x-on:keydown.home.prevent.stop="$focus.first()" x-on:keydown.end.prevent.stop="$focus.last()">
    {{ $slot }}
</div>

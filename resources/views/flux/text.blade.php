@blaze(fold: true)

@props([
    'inline' => false,
    'variant' => null,
    'color' => null,
    'size' => null,
])

@php
    // Colour only sets the hue. Variant tones it. Keep these as literal strings so Tailwind can see them.
    $hues = [
        'red' => '[--hue:var(--color-red-600)] dark:[--hue:var(--color-red-400)]',
        'orange' => '[--hue:var(--color-orange-600)] dark:[--hue:var(--color-orange-400)]',
        'amber' => '[--hue:var(--color-amber-600)] dark:[--hue:var(--color-amber-500)]',
        'yellow' => '[--hue:var(--color-yellow-600)] dark:[--hue:var(--color-yellow-500)]',
        'lime' => '[--hue:var(--color-lime-600)] dark:[--hue:var(--color-lime-500)]',
        'green' => '[--hue:var(--color-green-600)] dark:[--hue:var(--color-green-500)]',
        'emerald' => '[--hue:var(--color-emerald-600)] dark:[--hue:var(--color-emerald-400)]',
        'teal' => '[--hue:var(--color-teal-600)] dark:[--hue:var(--color-teal-400)]',
        'cyan' => '[--hue:var(--color-cyan-600)] dark:[--hue:var(--color-cyan-400)]',
        'sky' => '[--hue:var(--color-sky-600)] dark:[--hue:var(--color-sky-400)]',
        'blue' => '[--hue:var(--color-blue-600)] dark:[--hue:var(--color-blue-400)]',
        'indigo' => '[--hue:var(--color-indigo-600)] dark:[--hue:var(--color-indigo-400)]',
        'violet' => '[--hue:var(--color-violet-600)] dark:[--hue:var(--color-violet-400)]',
        'purple' => '[--hue:var(--color-purple-600)] dark:[--hue:var(--color-purple-400)]',
        'fuchsia' => '[--hue:var(--color-fuchsia-600)] dark:[--hue:var(--color-fuchsia-400)]',
        'pink' => '[--hue:var(--color-pink-600)] dark:[--hue:var(--color-pink-400)]',
        'rose' => '[--hue:var(--color-rose-600)] dark:[--hue:var(--color-rose-400)]',
    ];

    $hue = $color ? $hues[$color] ?? null : null;

    $colored = $hue
        ? $hue .
            ' [--ink:black] dark:[--ink:white] ' .
            match ($variant) {
                'strong' => 'text-[color-mix(in_oklab,var(--hue),var(--ink)_15%)]',
                'muted' => 'text-[color-mix(in_oklab,var(--hue)_70%,transparent)]',
                'subtle' => 'text-[color-mix(in_oklab,var(--hue)_45%,transparent)]',
                default => 'text-(--hue)',
            }
        : null;

    $zinc = match ($variant) {
        'strong' => '[:where(&)]:text-zinc-700 [:where(&)]:dark:text-zinc-50',
        'muted' => '[:where(&)]:text-zinc-600/70 [:where(&)]:dark:text-zinc-50/30',
        'subtle' => '[:where(&)]:text-zinc-400/80 [:where(&)]:dark:text-zinc-100/30',
        default => '[:where(&)]:text-zinc-600 [:where(&)]:dark:text-zinc-50/70',
    };

    $classes = Flux::classes()
        ->add('[:where(&)]:font-normal')
        ->add(
            match ($size) {
                'xl' => 'text-lg',
                'lg' => 'text-base',
                'sm' => 'text-xs',
                default => '[:where(&)]:text-sm',
            },
        )
        ->add($colored ?? $zinc);
@endphp
{{-- NOTE: It's important that this file has NO newline at the end of the file. --}}
<?php if ($inline) { ?><span {{ $attributes->class($classes) }} data-flux-text
    @if ($color) data-color="{{ $color }}" @endif>{{ $slot }}</span><?php } else { ?>
<p {{ $attributes->class($classes) }} data-flux-text
    @if ($color) data-color="{{ $color }}" @endif>{{ $slot }}</p><?php } ?>

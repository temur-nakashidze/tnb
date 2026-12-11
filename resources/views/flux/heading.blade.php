@blaze(fold: true)

@props([
    'size' => 'base',
    'accent' => false,
    'level' => null,
    'variant' => 'base',
])

@php
    $classes = Flux::classes()
        ->add('font-medium')
        ->add(
            match ($accent) {
                true => 'text-[var(--color-accent-content)]',
                default => '',
            },
        )
        ->add(
            match ($size) {
                '3xl' => 'text-3xl [&:has(+[data-flux-subheading])]:mb-3 [[data-flux-subheading]+&]:mt-3',
                '2xl' => 'text-2xl [&:has(+[data-flux-subheading])]:mb-2 [[data-flux-subheading]+&]:mt-2',
                'xl' => 'text-xl [&:has(+[data-flux-subheading])]:mb-2 [[data-flux-subheading]+&]:mt-2',
                'lg' => 'text-lg [&:has(+[data-flux-subheading])]:mb-2 [[data-flux-subheading]+&]:mt-2',
                'md' => 'text-md [&:has(+[data-flux-subheading])]:mb-2 [[data-flux-subheading]+&]:mt-2',
                'sm' => 'text-sm [&:has(+[data-flux-subheading])]:mb-2 [[data-flux-subheading]+&]:mt-2',
                default => 'text-base [&:has(+[data-flux-subheading])]:mb-2 [[data-flux-subheading]+&]:mt-2',
            },
        )
        ->add(
            match ($variant) {
                'muted' => '[:where(&)]:text-zinc-600 [:where(&)]:dark:text-zinc-200',
                'subtle' => '[:where(&)]:text-zinc-500 [:where(&)]:dark:text-zinc-300',
                default => '[:where(&)]:text-zinc-700 [:where(&)]:dark:text-zinc-50',
            },
        );
@endphp

<?php switch ((int) $level) {
    case 1: ?>
<h1 {{ $attributes->class($classes) }} data-flux-heading>{{ $slot }}</h1>
@break

<?php case 2: ?>
<h2 {{ $attributes->class($classes) }} data-flux-heading>{{ $slot }}</h2>
@break

<?php case 3: ?>
<h3 {{ $attributes->class($classes) }} data-flux-heading>{{ $slot }}</h3>
@break

<?php case 4: ?>
<h4 {{ $attributes->class($classes) }} data-flux-heading>{{ $slot }}</h4>
@break

<?php default: ?>
<div {{ $attributes->class($classes) }} data-flux-heading>{{ $slot }}</div>
<?php } ?>

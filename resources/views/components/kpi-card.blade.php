@props([
    'title',
    'badge',
    'badgeVariant' => 'ice-mint',
    'value',
    'valueSize' => 'text-3xl',
    'subtitle',
    'footerLabel',
    'footerValue',
    'footerValueClass' => 'text-ink',
    'variant' => 'default',
])

@php
    $isBlush = $variant === 'blush';
    $titleClass = $isBlush ? 'text-on-blush' : 'text-muted';
    $subtitleClass = $isBlush ? 'text-on-blush' : 'text-muted';
    $footerBorderClass = $isBlush ? 'border-accent-soft/30' : 'border-border-soft';
    $footerLabelClass = $isBlush ? 'text-on-blush' : 'text-muted';
@endphp

<x-card tag="article" :variant="$variant" padding="p-5" class="flex flex-col justify-between gap-4">
    <div class="flex items-center justify-between">
        <span class="text-xs font-bold {{ $titleClass }}">{{ $title }}</span>
        <x-badge :variant="$badgeVariant" size="sm">{{ $badge }}</x-badge>
    </div>

    <div>
        <p class="{{ $valueSize }} font-extrabold text-ink tabular-nums">{{ $value }}</p>
        <p class="text-xs {{ $subtitleClass }} mt-0.5">{{ $subtitle }}</p>
    </div>

    <div class="pt-3 border-t {{ $footerBorderClass }} flex items-center justify-between text-xs">
        <span class="{{ $footerLabelClass }}">{{ $footerLabel }}</span>
        <span class="font-bold {{ $footerValueClass }} tabular-nums">{{ $footerValue }}</span>
    </div>
</x-card>

@props([
    'variant' => 'ice-mint',
    'size' => 'md',
])

@php
    $variantClasses = match ($variant) {
        'blush' => 'bg-blush text-on-blush',
        'card' => 'bg-card text-on-blush',
        'card-mint' => 'bg-card text-on-ice-mint',
        default => 'bg-ice-mint text-on-ice-mint',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-2.5 py-0.5 text-xs',
        'xs' => 'px-2 py-0.5 text-xs',
        default => 'px-3 py-1 text-xs',
    };
@endphp

<span {{ $attributes->class(['rounded-full font-bold tabular-nums', $variantClasses, $sizeClasses]) }}>
    {{ $slot }}
</span>

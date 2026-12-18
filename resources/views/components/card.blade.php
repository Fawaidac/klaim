@props([
    'tag' => 'section',
    'variant' => 'default',
    'padding' => 'p-6',
])

@php
    $surfaceClasses = match ($variant) {
        'blush' => 'bg-blush border border-border-soft',
        default => 'bg-card border border-border-soft',
    };
@endphp

<{{ $tag }} {{ $attributes->class([$surfaceClasses, 'rounded-2xl shadow-sm', $padding]) }}>
    {{ $slot }}
</{{ $tag }}>

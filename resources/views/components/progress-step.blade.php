@props([
    'label',
    'value',
    'percentageText' => null,
    'valueClass' => 'text-ink',
    'widthPercent' => 100,
    'barColor' => 'bg-accent',
])

<div class="flex flex-col gap-1.5">
    <div class="flex items-center justify-between text-xs">
        <span class="font-semibold text-ink">{{ $label }}</span>
        <span class="font-bold {{ $valueClass }} tabular-nums">
            {{ $value }}
            @if ($percentageText)
                <span class="text-muted font-normal">{{ $percentageText }}</span>
            @endif
        </span>
    </div>
    <div class="w-full h-2.5 rounded-full bg-canvas overflow-hidden">
        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ min(100, max(0, (float) $widthPercent)) }}%;"></div>
    </div>
</div>

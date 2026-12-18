@props([
    'title',
    'subtitle',
    'periodLabel',
    'badgeVariant' => 'blush',
    'tbodyId',
    'days' => [],
    'rajal' => [],
    'ranap' => [],
])

<x-card tag="article" class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-ink">{{ $title }}</h2>
            <p class="text-xs text-muted">{{ $subtitle }}</p>
        </div>
        <x-badge :variant="$badgeVariant">{{ $periodLabel }}</x-badge>
    </div>

    <div class="overflow-x-auto rounded-xl border border-border-soft">
        <table class="w-full border-collapse text-[10px] tabular-nums whitespace-nowrap">
            <thead>
                <tr class="bg-accent text-white">
                    <th class="sticky left-0 z-10 bg-accent py-2 px-2 text-left font-bold border-r border-white/15">
                        KATEGORI
                    </th>
                    @foreach ($days as $dayInfo)
                        <th class="py-2 px-0.5 text-center font-bold">{{ $dayInfo['day'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody id="{{ $tbodyId }}" class="divide-y divide-border-soft">
                <tr>
                    <td class="sticky left-0 z-10 bg-card py-2 px-2 font-bold text-muted border-r border-border-soft">
                        Hari
                    </td>
                    @foreach ($days as $dayInfo)
                        <td @class([
                            'py-2 px-0.5 text-center',
                            'bg-blush text-on-blush font-semibold' => $dayInfo['isWeekend'],
                            'bg-canvas text-muted' => ! $dayInfo['isWeekend'],
                        ])>
                            {{ $dayInfo['dayName'] }}
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-card py-2 px-2 font-bold text-ink border-r border-border-soft">
                        RAWAT JALAN
                    </td>
                    @foreach ($days as $index => $dayInfo)
                        <td class="py-2 px-0.5 text-center text-ink">
                            {{ number_format($rajal[$index] ?? 0, 0, ',', '.') }}
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-card py-2 px-2 font-bold text-ink border-r border-border-soft">
                        RAWAT INAP
                    </td>
                    @foreach ($days as $index => $dayInfo)
                        <td class="py-2 px-0.5 text-center text-ink">
                            {{ number_format($ranap[$index] ?? 0, 0, ',', '.') }}
                        </td>
                    @endforeach
                </tr>
                <tr class="bg-blush/60 font-bold">
                    <td class="sticky left-0 z-10 bg-blush py-2 px-2 text-on-blush border-r border-border-soft">
                        TOTAL
                    </td>
                    @foreach ($days as $index => $dayInfo)
                        @php
                            $total = ($rajal[$index] ?? 0) + ($ranap[$index] ?? 0);
                        @endphp
                        <td class="py-2 px-0.5 text-center text-ink">
                            {{ number_format($total, 0, ',', '.') }}
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>
</x-card>

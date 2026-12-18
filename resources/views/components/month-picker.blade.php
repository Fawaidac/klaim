@props([
    'id' => 'filter-bulan',
    'name' => 'bulan',
    'value' => now()->format('Y-m'),
    'label' => 'Pilih Bulan',
])

@php
    $monthNamesFull = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $parsedYear = (int) now()->format('Y');
    $parsedMonth = (int) now()->format('m');

    if (preg_match('/^(\d{4})-(\d{2})$/', (string) $value, $matches)) {
        $parsedYear = (int) $matches[1];
        $parsedMonth = max(1, min(12, (int) $matches[2]));
    }

    $normalizedValue = sprintf('%04d-%02d', $parsedYear, $parsedMonth);
    $displayLabel = ($monthNamesFull[$parsedMonth] ?? 'Desember') . ' ' . $parsedYear;
@endphp

<div class="custom-month-picker relative flex flex-col gap-1" data-picker-id="{{ $id }}">
    <span class="text-xs font-semibold text-ink">{{ $label }}</span>

    <input id="{{ $id }}" name="{{ $name }}" type="hidden" value="{{ $normalizedValue }}">

    <button id="{{ $id }}-trigger" type="button" aria-haspopup="dialog" aria-expanded="false"
        aria-controls="{{ $id }}-popover"
        class="w-full rounded-xl border border-border-soft bg-canvas text-ink text-xs font-medium pl-2.5 pr-2 py-2 flex items-center justify-between gap-1.5 hover:border-accent-soft focus:outline-none focus:border-accent focus:ring-1 focus:ring-accent transition-colors">
        <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
            <span class="material-symbols-outlined text-base text-accent shrink-0" aria-hidden="true">calendar_month</span>
            <span id="{{ $id }}-display" class="font-semibold text-ink whitespace-nowrap">{{ $displayLabel }}</span>
        </span>
        <span class="material-symbols-outlined text-base text-muted shrink-0" aria-hidden="true">expand_more</span>
    </button>

    <div id="{{ $id }}-popover" role="dialog" aria-label="Pilih bulan dan tahun" hidden
        class="absolute left-0 top-full mt-2 z-40 w-72 bg-card border border-border-soft rounded-2xl shadow-xl p-4 flex flex-col gap-3.5">
        {{-- Year Header --}}
        <div class="flex items-center justify-between pb-2.5 border-b border-border-soft">
            <button type="button" data-picker-action="prev-year" aria-label="Tahun sebelumnya"
                class="w-8 h-8 rounded-xl border border-border-soft bg-canvas text-ink hover:bg-blush hover:text-on-blush hover:border-accent-soft flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_left</span>
            </button>

            <span id="{{ $id }}-year-label" class="text-sm font-extrabold text-ink tabular-nums">
                {{ $parsedYear }}
            </span>

            <button type="button" data-picker-action="next-year" aria-label="Tahun berikutnya"
                class="w-8 h-8 rounded-xl border border-border-soft bg-canvas text-ink hover:bg-blush hover:text-on-blush hover:border-accent-soft flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-base" aria-hidden="true">chevron_right</span>
            </button>
        </div>

        {{-- 12 Months Grid --}}
        <div id="{{ $id }}-grid" class="grid grid-cols-3 gap-2">
            @foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $idx => $shortName)
                @php
                    $mNum = $idx + 1;
                    $isSelected = ($mNum === $parsedMonth);
                @endphp
                <button type="button" data-month="{{ $mNum }}"
                    @class([
                        'month-option rounded-xl py-2 px-2 text-xs font-semibold transition-colors text-center',
                        'bg-accent text-white shadow-sm' => $isSelected,
                        'bg-canvas text-ink hover:bg-blush hover:text-on-blush' => ! $isSelected,
                    ])>
                    {{ $shortName }}
                </button>
            @endforeach
        </div>

        {{-- Footer Quick Actions --}}
        <div class="pt-2.5 border-t border-border-soft flex items-center justify-between text-xs">
            <button type="button" data-picker-action="today"
                class="font-bold text-accent hover:text-on-blush transition-colors">
                Bulan Ini
            </button>
            <button type="button" data-picker-action="close"
                class="rounded-lg bg-ice-mint text-on-ice-mint px-2.5 py-1 font-semibold hover:opacity-90 transition-opacity">
                Tutup
            </button>
        </div>
    </div>
</div>

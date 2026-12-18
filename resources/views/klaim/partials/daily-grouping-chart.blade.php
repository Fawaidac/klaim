<x-card tag="section" class="flex flex-col gap-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-ink">Grafik Capaian Grouping Bulan {{ $periodLabel }}</h2>
            <p class="text-xs text-muted">
                Perbandingan harian jumlah SEP dan nominal tarif INACBG (Tanggal 01–{{ count($days) }} {{ $periodLabel }})
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs">
            <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-sm bg-plum-dark inline-block" aria-hidden="true"></span>
                <span class="font-semibold text-ink">SEP (Kasus)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-sm bg-accent inline-block" aria-hidden="true"></span>
                <span class="font-semibold text-ink">INACBG (Nominal)</span>
            </div>
            <div class="inline-flex items-center gap-1.5 rounded-full bg-blush text-on-blush px-2.5 py-0.5 font-bold">
                <span class="w-3 h-0.5 bg-on-blush inline-block" aria-hidden="true"></span>
                <span>Target 1 M / hari</span>
            </div>
        </div>
    </div>

    {{-- Hover Detail Pill --}}
    <div id="daily-chart-detail"
        class="rounded-xl bg-ice-mint px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <span class="font-semibold text-on-ice-mint">Arahkan kursor pada grafik batang harian untuk melihat detail</span>
        <span class="font-bold text-on-blush tabular-nums">Periode {{ $periodLabel }}</span>
    </div>

    {{-- Chart Container --}}
    <div class="relative pt-2 pb-1">
        <div class="flex items-stretch gap-3">
            {{-- Left Y-Axis (SEP) --}}
            @php
                $bars = $dailyChart['bars'];
                $maxSep = $dailyChart['maxSep'];
                $maxInacbg = $dailyChart['maxInacbg'];
                $targetHeightPct = $dailyChart['targetHeightPct'];
            @endphp
            <div
                class="hidden sm:flex flex-col justify-between text-right text-xs text-muted tabular-nums pb-6 pr-1 shrink-0">
                <span>{{ number_format($maxSep, 0, ',', '.') }}</span>
                <span>{{ number_format((int) round($maxSep * 2 / 3), 0, ',', '.') }}</span>
                <span>{{ number_format((int) round($maxSep / 3), 0, ',', '.') }}</span>
                <span>0</span>
            </div>

            {{-- Plot Area --}}
            <div class="relative flex-1 min-w-0">
                {{-- Horizontal Gridlines --}}
                <div class="absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between pointer-events-none"
                    aria-hidden="true">
                    <div class="border-t border-border-soft w-full"></div>
                    <div class="border-t border-border-soft w-full"></div>
                    <div class="border-t border-border-soft w-full"></div>
                    <div class="border-t border-border-soft w-full"></div>
                </div>

                {{-- Target 1 M Line --}}
                <div class="absolute inset-x-0 bottom-6 pointer-events-none" style="height: {{ $targetHeightPct }}%;" aria-hidden="true">
                    <div class="border-t-2 border-dashed border-on-blush w-full relative">
                        <span
                            class="absolute right-0 -top-5 rounded bg-blush text-on-blush px-2 py-0.5 text-xs font-bold">
                            Target 1 M Perhari
                        </span>
                    </div>
                </div>

                {{-- 31-Day Bars --}}
                <div id="daily-bars-grid" class="relative z-10 grid gap-1 items-end h-56 pb-6"
                    style="grid-template-columns: repeat({{ count($bars) }}, minmax(0, 1fr));">
                    @foreach ($bars as $bar)
                        <div class="daily-bar-group flex flex-col items-center h-full justify-end group cursor-pointer"
                            data-day="{{ $bar['dataDay'] }}" data-sep="{{ $bar['sep'] }}"
                            data-inacbg="{{ $bar['inacbg'] }}">
                            <div class="w-full flex items-end justify-center gap-0.5 h-full">
                                @if ($bar['isEmpty'])
                                    <div class="w-1.5 rounded-t bg-bar-neutral" style="height: 1%;"></div>
                                    <div class="w-1.5 rounded-t bg-bar-neutral" style="height: 1%;"></div>
                                @else
                                    <div class="w-1.5 rounded-t bg-plum-dark transition-opacity group-hover:opacity-80"
                                        style="height: {{ $bar['sepHeight'] }}%;"></div>
                                    <div class="w-1.5 rounded-t bg-accent transition-opacity group-hover:opacity-80"
                                        style="height: {{ $bar['inacbgHeight'] }}%;"></div>
                                @endif
                            </div>
                            <span @class([
                                'text-[11px] mt-1.5 tabular-nums',
                                'font-bold text-accent' => $bar['highlight'],
                                'text-muted' => ! $bar['highlight'],
                            ])>
                                {{ $bar['day'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Right Y-Axis (INACBG Rupiah) --}}
            <div
                class="hidden sm:flex flex-col justify-between text-left text-xs text-muted tabular-nums pb-6 pl-1 shrink-0">
                <span>Rp {{ number_format($maxInacbg / 1000000000, 1, ',', '.') }} M</span>
                <span>Rp {{ number_format(($maxInacbg * 2 / 3) / 1000000, 0, ',', '.') }} Jt</span>
                <span>Rp {{ number_format(($maxInacbg / 3) / 1000000, 0, ',', '.') }} Jt</span>
                <span>Rp 0</span>
            </div>
        </div>
    </div>
</x-card>

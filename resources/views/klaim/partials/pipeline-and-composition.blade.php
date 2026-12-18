<section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
    {{-- Left (7 cols): Alur Kelengkapan Berkas Klaim --}}
    <x-card tag="article" class="lg:col-span-7 flex flex-col justify-between gap-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-ink">Alur Proses Berkas Klaim</h2>
                <p class="text-xs text-muted">Progres dari penerbitan SEP hingga grouping final INACBG</p>
            </div>
            <x-badge variant="ice-mint">{{ $pipeline['badge'] }}</x-badge>
        </div>

        <div class="flex flex-col gap-3.5">
            @foreach ($pipeline['steps'] as $step)
                <x-progress-step
                    :label="$step['label']"
                    :value="$step['value']"
                    :percentage-text="$step['percentageText']"
                    :value-class="$step['valueClass']"
                    :width-percent="$step['widthPercent']"
                    :bar-color="$step['barColor']"
                />
            @endforeach
        </div>

        <div class="rounded-xl bg-ice-mint p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="font-semibold text-on-ice-mint">
                Belum Diterima IPKBPK ({{ number_format($pipeline['pending']['total'], 0, ',', '.') }} kasus):
            </span>
            <div class="flex items-center gap-4 tabular-nums">
                <span>RANAP: <strong class="text-ink">{{ number_format($pipeline['pending']['ranap'], 0, ',', '.') }}</strong></span>
                <span>RAJAL: <strong class="text-ink">{{ number_format($pipeline['pending']['rajal'], 0, ',', '.') }}</strong></span>
            </div>
        </div>
    </x-card>

    {{-- Right (5 cols): Proporsi Tarif Final Ranap vs Rajal --}}
    <x-card tag="article" class="lg:col-span-5 flex flex-col justify-between gap-5">
        <div>
            <h2 class="text-base font-bold text-ink">Komposisi Tarif Final</h2>
            <p class="text-xs text-muted">Perbandingan kontribusi tarif Rawat Inap &amp; Rawat Jalan</p>
        </div>

        <div class="flex flex-col gap-3">
            @foreach ($tarifComposition as $item)
                <div class="rounded-xl {{ $item['containerClass'] }} p-4 flex flex-col gap-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold {{ $item['textClass'] }}">{{ $item['label'] }}</span>
                        <x-badge :variant="$item['badgeVariant']" size="xs">{{ $item['countLabel'] }}</x-badge>
                    </div>
                    <p class="text-xl font-extrabold text-ink tabular-nums">{{ $item['amount'] }}</p>
                    <div class="w-full h-1.5 rounded-full bg-card overflow-hidden mt-1">
                        <div class="h-full {{ $item['barClass'] }}" style="width: {{ $item['widthPercent'] }}%;"></div>
                    </div>
                    <span class="text-xs {{ $item['textClass'] }}">{{ $item['percentageLabel'] }}</span>
                </div>
            @endforeach
        </div>
    </x-card>
</section>

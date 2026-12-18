<x-card tag="section" class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-ink">SEP KRS Rawat Jalan</h2>
            <p class="text-xs text-muted">Rekapitulasi penyelesaian klaim dan nominal final per unit layanan Rawat Jalan</p>
        </div>
        <x-badge variant="blush">{{ count($rajalUnits) }} Unit</x-badge>
    </div>

    <div class="overflow-x-auto rounded-xl border border-border-soft">
        <table class="w-full border-collapse text-xs tabular-nums">
            <thead>
                <tr class="bg-accent text-white">
                    <th class="py-2.5 px-3 text-center font-bold">NO</th>
                    <th class="py-2.5 px-3 text-left font-bold">UNIT</th>
                    <th class="py-2.5 px-3 text-right font-bold">SEP KRS</th>
                    <th class="py-2.5 px-3 text-right font-bold">SEP FINAL KLAIM</th>
                    <th class="py-2.5 px-3 text-right font-bold">NOMINAL SEP FINAL KLAIM</th>
                    <th class="py-2.5 px-3 text-right font-bold">SISA SEP KRS</th>
                    <th class="py-2.5 px-3 text-right font-bold">PROSENTASE PENYELESAIAN</th>
                    <th class="py-2.5 px-3 text-center font-bold">AKSI</th>
                </tr>
            </thead>
            <tbody id="tbody-sep-krs-rajal" class="divide-y divide-border-soft">
                @forelse ($rajalUnits as $index => $item)
                    @php
                        $pct = $item['pct'];
                        $barClass = $pct >= 90 ? 'bg-accent' : ($pct >= 70 ? 'bg-accent-soft' : 'bg-plum-dark');
                    @endphp
                    <tr class="hover:bg-canvas/70 transition-colors">
                        <td class="py-2.5 px-3 text-center text-muted">{{ $index + 1 }}</td>
                        <td class="py-2.5 px-3 font-bold text-ink">{{ $item['unit'] }}</td>
                        <td class="py-2.5 px-3 text-right text-ink">{{ number_format($item['krs'], 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right text-ink">{{ number_format($item['finalKlaim'], 0, ',', '.') }}</td>
                        <td class="py-2.5 px-3 text-right font-semibold text-ink">{{ $item['nominal'] }}</td>
                        <td @class([
                            'py-2.5 px-3 text-right',
                            'text-on-blush font-semibold' => $item['sisa'] > 0,
                            'text-muted' => $item['sisa'] <= 0,
                        ])>
                            {{ number_format($item['sisa'], 0, ',', '.') }}
                        </td>
                        <td class="py-2.5 px-3 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <div class="w-16 h-1.5 rounded-full bg-bar-neutral overflow-hidden">
                                    <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $pct }}%;"></div>
                                </div>
                                <span class="font-bold text-ink w-9 text-right">{{ $pct }}%</span>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <button type="button" data-unit="{{ $item['unit'] }}" data-kode-poli="{{ $item['kodePoli'] }}"
                                class="btn-dl-unit inline-flex items-center gap-1 rounded-lg border border-border-soft bg-card px-2.5 py-1 text-[11px] font-semibold text-ink hover:bg-blush hover:text-on-blush hover:border-accent-soft transition-colors">
                                Download Excel
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-6 px-3 text-center text-muted">
                            Tidak ada data SEP KRS Rawat Jalan untuk periode dan filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

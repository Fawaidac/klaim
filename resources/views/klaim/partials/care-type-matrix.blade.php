<x-card tag="section" class="flex flex-col gap-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-ink">Matriks Rekapitulasi Per Jenis Rawat</h2>
            <p class="text-xs text-muted">Ringkasan angka kasus dan nominal tarif INACBG {{ $periodLabel }}</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-border-soft text-muted">
                    <th class="py-2.5 pr-4 font-bold">Jenis Rawat</th>
                    <th class="py-2.5 px-4 font-bold text-right">Belum Diterima IPKBPK</th>
                    <th class="py-2.5 px-4 font-bold text-right">Berkas Final</th>
                    <th class="py-2.5 px-4 font-bold text-right">Nominal Final</th>
                    <th class="py-2.5 px-4 font-bold text-right">Belum Final</th>
                    <th class="py-2.5 pl-4 font-bold text-right">Nominal Belum Final</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-soft tabular-nums">
                @foreach ($careTypeMatrix['rows'] as $row)
                    <tr>
                        <td class="py-3 pr-4 font-bold text-ink">{{ $row['label'] }}</td>
                        <td class="py-3 px-4 text-right text-ink">{{ $row['belumDiterima'] }}</td>
                        <td class="py-3 px-4 text-right text-ink">{{ $row['berkasFinal'] }}</td>
                        <td class="py-3 px-4 text-right font-bold text-ink">{{ $row['nominalFinal'] }}</td>
                        <td class="py-3 px-4 text-right text-ink">{{ $row['belumFinal'] }}</td>
                        <td class="py-3 pl-4 text-right font-semibold text-ink">{{ $row['nominalBelumFinal'] }}</td>
                    </tr>
                @endforeach

                <tr class="bg-blush/60 font-bold">
                    <td class="py-3 pr-4 text-on-blush rounded-l-lg">{{ $careTypeMatrix['total']['label'] }}</td>
                    <td class="py-3 px-4 text-right text-on-blush">{{ $careTypeMatrix['total']['belumDiterima'] }}</td>
                    <td class="py-3 px-4 text-right text-ink">{{ $careTypeMatrix['total']['berkasFinal'] }}</td>
                    <td class="py-3 px-4 text-right text-ink">{{ $careTypeMatrix['total']['nominalFinal'] }}</td>
                    <td class="py-3 px-4 text-right text-on-blush">{{ $careTypeMatrix['total']['belumFinal'] }}</td>
                    <td class="py-3 pl-4 text-right text-on-blush rounded-r-lg">
                        {{ $careTypeMatrix['total']['nominalBelumFinal'] }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</x-card>

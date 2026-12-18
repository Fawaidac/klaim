<section class="flex flex-col gap-5">
    <x-daily-recap-table
        title="Rekapitulasi Harian SEP KRS"
        :subtitle="'Rincian harian Rawat Jalan & Rawat Inap periode 01–' . count($days) . ' ' . $periodLabel"
        :period-label="$periodLabel"
        badge-variant="blush"
        tbody-id="tbody-sep-krs"
        :days="$days"
        :rajal="$dailySepKrs['rajal']"
        :ranap="$dailySepKrs['ranap']"
    />

    <x-daily-recap-table
        title="Rekapitulasi Harian SEP Terbit"
        :subtitle="'Rincian harian penerbitan SEP Rawat Jalan & Rawat Inap periode 01–' . count($days) . ' ' . $periodLabel"
        :period-label="$periodLabel"
        badge-variant="ice-mint"
        tbody-id="tbody-sep-terbit"
        :days="$days"
        :rajal="$dailySepTerbit['rajal']"
        :ranap="$dailySepTerbit['ranap']"
    />
</section>

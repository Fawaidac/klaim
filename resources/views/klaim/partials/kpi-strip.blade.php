<section class="grid grid-cols-1 md:grid-cols-3 gap-5 items-stretch">
    @foreach ($kpis as $kpi)
        <x-kpi-card
            :title="$kpi['title']"
            :badge="$kpi['badge']"
            :badge-variant="$kpi['badgeVariant']"
            :value="$kpi['value']"
            :value-size="$kpi['valueSize']"
            :subtitle="$kpi['subtitle']"
            :footer-label="$kpi['footerLabel']"
            :footer-value="$kpi['footerValue']"
            :footer-value-class="$kpi['footerValueClass']"
            :variant="$kpi['variant']"
        />
    @endforeach
</section>

<header class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-ink tracking-tight">Ringkasan Klaim &amp; INACBG</h1>
        <p class="text-xs sm:text-sm text-muted mt-0.5">
            Periode {{ $periodLabel }} &middot; Layanan: {{ $filters['jenisLabel'] }} &middot; Unit: {{ $filters['unitLabel'] }}
        </p>
    </div>

    <div
        class="inline-flex items-center gap-2 rounded-full bg-card border border-border-soft px-3.5 py-1.5 text-xs font-semibold text-ink shadow-sm">
        <span class="w-2 h-2 rounded-full bg-accent" aria-hidden="true"></span>
        <span>{{ $periodLabel }}</span>
    </div>
</header>

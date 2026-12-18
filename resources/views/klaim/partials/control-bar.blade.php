<x-card id="control-bar" tag="section" aria-label="Kontrol dan Filter Data"
    data-units-url="{{ route('klaim.units') }}"
    data-data-url="{{ route('klaim.data') }}"
    data-export-url="{{ route('klaim.export-excel') }}"
    class="flex flex-col gap-4">
    {{-- Row 1: Brand + Primary Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo-rsd-soebandi.png') }}" alt="Logo RSD dr. Soebandi Jember"
                class="w-11 h-11 rounded-full object-contain shrink-0">
            <div>
                <p class="text-sm font-extrabold text-ink leading-tight">Monitoring Klaim RSD dr. Soebandi Jember</p>
                <p class="text-xs text-muted leading-tight">INACBG &amp; IPKBPK</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button id="btn-sync-klaim" type="button"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-accent text-white px-4 py-2 text-xs font-bold shadow-sm hover:opacity-90 transition-opacity">
                <span class="material-symbols-outlined text-base" aria-hidden="true">sync</span>
                <span>Sinkron Data Klaim</span>
            </button>
            <button id="btn-download-ipkbpk" type="button"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-border-soft bg-card text-ink px-4 py-2 text-xs font-semibold hover:bg-ice-mint transition-colors">
                <span class="material-symbols-outlined text-base text-accent" aria-hidden="true">download</span>
                <span>Download Excel IPKBPK</span>
            </button>
        </div>
    </div>

    {{-- Row 2: Horizontal Filter Form + Excel Upload --}}
    <div class="pt-3.5 border-t border-border-soft grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
        {{-- Filter Controls --}}
        <form id="filter-form" method="GET" action="{{ route('klaim.index') }}"
            class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-[minmax(0,0.9fr)_minmax(0,1fr)_minmax(176px,1.25fr)_auto] gap-2.5 items-end">
            <label class="flex flex-col gap-1">
                <span class="text-xs font-semibold text-ink">Jenis Layanan</span>
                <select id="filter-jenis" name="jenis"
                    class="rounded-xl border border-border-soft bg-canvas text-ink text-xs font-medium px-3 py-2 focus:border-accent focus:ring-1 focus:ring-accent">
                    <option value="" @selected($filters['jenis'] === '')>ALL</option>
                    @foreach ($filterOptions['jenis'] as $option)
                        <option value="{{ $option['id'] }}" @selected($filters['jenis'] === $option['id'])>
                            {{ $option['nama'] }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1">
                <span class="text-xs font-semibold text-ink">Unit Layanan</span>
                <select id="filter-unit" name="unit" data-selected="{{ $filters['unit'] }}"
                    class="rounded-xl border border-border-soft bg-canvas text-ink text-xs font-medium px-3 py-2 focus:border-accent focus:ring-1 focus:ring-accent">
                    <option value="" @selected($filters['unit'] === '')>All</option>
                    @foreach ($filterOptions['unit'] as $option)
                        <option value="{{ $option['id'] }}" @selected($filters['unit'] === $option['id'])>
                            {{ $option['nama'] }}
                        </option>
                    @endforeach
                </select>
            </label>

            <x-month-picker id="filter-bulan" name="bulan" :value="$filters['bulan']" label="Pilih Bulan" />

            <button id="btn-tampilkan" type="submit"
                class="w-full sm:w-auto whitespace-nowrap inline-flex items-center justify-center gap-2 rounded-xl bg-accent text-white px-4 py-2 text-xs font-bold hover:opacity-90 transition-all disabled:opacity-80 disabled:cursor-wait">
                <span id="btn-tampilkan-icon" class="material-symbols-outlined text-base" aria-hidden="true">filter_list</span>
                <svg id="btn-tampilkan-spinner" hidden class="animate-spin h-4 w-4 text-white shrink-0"
                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                <span id="btn-tampilkan-label">Tampilkan</span>
            </button>
        </form>

        {{-- Excel Upload Strip --}}
        <div class="lg:col-span-5 flex flex-col gap-1">
            <span class="text-xs font-semibold text-ink">Unggah Berkas (.xlsx)</span>
            <div class="flex items-center gap-2">
                <label
                    class="flex-1 min-w-0 rounded-xl border border-dashed border-accent-soft bg-blush px-3 py-1.5 flex items-center gap-2 cursor-pointer hover:opacity-90 transition-opacity">
                    <span class="material-symbols-outlined text-lg text-accent shrink-0"
                        aria-hidden="true">upload_file</span>
                    <span class="text-xs font-bold text-on-blush shrink-0">Pilih File (.xlsx)</span>
                    <span id="file-name-display" class="font-mono text-xs text-muted truncate">No file chosen</span>
                    <input id="excel-upload" type="file" accept=".xlsx,.xls" class="sr-only">
                </label>
                <button id="btn-kirim-data" type="button"
                    class="shrink-0 rounded-xl bg-accent text-white px-4 py-2 text-xs font-bold hover:opacity-90 transition-opacity">
                    Kirim Data
                </button>
            </div>
        </div>
    </div>
</x-card>

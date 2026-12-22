@extends('layouts.app')

@section('title', 'Monitoring Klaim INACBG — Konsep Split Workspace')

@section('topbar')
    @include('klaim.partials.control-bar')
@endsection

@section('content')
    @include('klaim.partials.page-header')

    @if (! empty($dbError))
        <div role="alert"
            class="rounded-xl border border-accent-soft/50 bg-blush text-on-blush px-4 py-3 flex items-center gap-2.5 text-xs font-semibold">
            <span class="material-symbols-outlined text-base text-accent" aria-hidden="true">warning</span>
            <span>{{ $dbError }}</span>
        </div>
    @endif

    <x-toast />

    @include('klaim.partials.kpi-strip')

    @include('klaim.partials.pipeline-and-composition')

    @include('klaim.partials.care-type-matrix')

    @include('klaim.partials.daily-grouping-chart')

    @include('klaim.partials.daily-recap-tables')

    @include('klaim.partials.rajal-unit-table')
@endsection

@push('floating')
    <div id="filter-loading-overlay" role="status" aria-live="polite" hidden
        class="fixed inset-0 z-40 bg-canvas/65 backdrop-blur-[2px] flex items-center justify-center p-4">
        <div
            class="bg-card border border-border-soft rounded-2xl shadow-xl px-6 py-4 flex items-center gap-3.5">
            <div class="w-9 h-9 rounded-xl bg-blush flex items-center justify-center shrink-0">
                <svg class="animate-spin h-5 w-5 text-accent" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold text-ink">Memuat Data Klaim...</p>
                <p class="text-[11px] text-muted">Menarik rekapitulasi terbaru dari SIMRS</p>
            </div>
        </div>
    </div>

    <x-chatbot-widget />
@endpush

@push('scripts')
    <script src="{{ asset('js/monitoring-klaim.js') }}?v={{ filemtime(public_path('js/monitoring-klaim.js')) }}" defer></script>
@endpush

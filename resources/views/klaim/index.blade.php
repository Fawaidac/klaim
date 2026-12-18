@extends('layouts.app')

@section('title', 'Monitoring Klaim INACBG — Konsep Split Workspace')

@section('topbar')
    @include('klaim.partials.control-bar')
@endsection

@section('content')
    @include('klaim.partials.page-header')

    <x-toast />

    @include('klaim.partials.kpi-strip')

    @include('klaim.partials.pipeline-and-composition')

    @include('klaim.partials.care-type-matrix')

    @include('klaim.partials.daily-grouping-chart')

    @include('klaim.partials.daily-recap-tables')

    @include('klaim.partials.rajal-unit-table')
@endsection

@push('floating')
    <x-chatbot-widget />
@endpush

@push('scripts')
    <script src="{{ asset('js/monitoring-klaim.js') }}" defer></script>
@endpush

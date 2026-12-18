<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale() ?: 'id') }}">

<head>
    @include('layouts.partials.head')
</head>

<body class="bg-canvas text-ink font-sans antialiased">
    <div class="min-h-screen flex flex-col">
        @hasSection('topbar')
            <div class="w-full max-w-7xl mx-auto px-6 lg:px-8 pt-6 lg:pt-8">
                @yield('topbar')
            </div>
        @endif

        <main class="flex-1 w-full max-w-7xl mx-auto px-6 lg:px-8 pt-6 pb-8 flex flex-col gap-6">
            @yield('content')
        </main>
    </div>

    @stack('floating')
    @stack('scripts')
</body>

</html>

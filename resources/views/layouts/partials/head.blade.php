<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', 'Monitoring Klaim INACBG — RSD dr. Soebandi Jember')</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@500&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        globalThis.tailwind = globalThis.tailwind || {};
        globalThis.tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'canvas': '#F7F8FA',
                        'card': '#FFFFFF',
                        'ink': '#111827',
                        'muted': '#525B66',
                        'border-soft': '#E6E9EF',
                        'accent': '#CF3D59',
                        'accent-soft': '#F4728A',
                        'blush': '#FCEBEF',
                        'on-blush': '#7A1D32',
                        'ice-mint': '#F3EFF1',
                        'on-ice-mint': '#3B2832',
                        'bar-neutral': '#E6DCE1',
                        'plum-dark': '#5E4B52'
                    },
                    fontFamily: {
                        'sans': ['"Plus Jakarta Sans"', 'sans-serif'],
                        'mono': ['"Source Code Pro"', 'monospace']
                    },
                    borderRadius: {
                        'xl': '16px',
                        '2xl': '20px',
                        'full': '9999px'
                    }
                }
            }
        };
    </script>
    <style>
        .material-symbols-outlined {
            display: inline-block;
            width: 1em;
            height: 1em;
            line-height: 1 !important;
            box-sizing: content-box;
            overflow: hidden;
            white-space: nowrap;
            direction: ltr;
            vertical-align: middle;
        }

        [hidden] {
            display: none !important;
        }
    </style>
@endif

@stack('styles')

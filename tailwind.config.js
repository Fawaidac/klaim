import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                canvas: '#F7F8FA',
                card: '#FFFFFF',
                ink: '#111827',
                muted: '#525B66',
                'border-soft': '#E6E9EF',
                accent: '#CF3D59',
                'accent-soft': '#F4728A',
                blush: '#FCEBEF',
                'on-blush': '#7A1D32',
                'ice-mint': '#F3EFF1',
                'on-ice-mint': '#3B2832',
                'bar-neutral': '#E6DCE1',
                'plum-dark': '#5E4B52',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"Source Code Pro"', ...defaultTheme.fontFamily.mono],
            },
            borderRadius: {
                xl: '16px',
                '2xl': '20px',
                full: '9999px',
            },
        },
    },
    plugins: [forms],
};

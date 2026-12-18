import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Loaded by resources/css/app.css through @config (Tailwind v4 does not read this file on its own).
 *
 * Colours and shadows are set at the top of `theme`, not under `extend`, so the
 * ROKZ tokens are the only colours and shadows that exist. A class such as
 * `bg-teal-50` produces no CSS at all.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],

    theme: {
        colors: {
            transparent: 'transparent',
            current: 'currentColor',
            inherit: 'inherit',
            ink: '#0B1220',
            slate: '#475569',
            mute: '#94A3B8',
            line: '#E2E8F0',
            canvas: '#FFFFFF',
            wash: '#F7F9FC',
            primary: {
                DEFAULT: '#1E5EFF',
                dark: '#1747C4',
                wash: '#EEF3FF',
            },
            success: '#0E8F5A',
            warn: '#B45309',
            danger: '#C0342B',
            accent: '#0FB5A5',
        },
        boxShadow: {
            none: 'none',
            sm: '0 1px 2px 0 rgba(11, 18, 32, 0.05)',
            md: '0 4px 6px -1px rgba(11, 18, 32, 0.08), 0 2px 4px -1px rgba(11, 18, 32, 0.04)',
        },
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                controls: '8px',
                cards: '12px',
                pills: '9999px',
            },
        },
    },

    plugins: [forms],
};

import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                dentra: {
                    canvas: '#F4F7FB',
                    surface: '#FFFFFF',
                    subtle: '#F8FAFD',
                    border: '#E6EEF6',
                    borderStrong: '#D4E0EC',
                    ink: '#25324A',
                    navy: '#273047',
                    secondary: '#64748B',
                    muted: '#7E8DA3',
                    blue: '#5B9DF9',
                    blueDark: '#4387E8',
                    blueInk: '#3B7DDD',
                    pale: '#EAF4FF',
                    wash: '#F2F8FF',
                    pink: '#D985AA',
                    pinkSoft: '#FCEBF3',
                    teal: '#2BA89B',
                    tealSoft: '#E6F7F5',
                    emerald: '#2E9E63',
                    emeraldSoft: '#E9F9F0',
                    amber: '#C98520',
                    amberSoft: '#FFF4E4',
                    danger: '#DC4C64',
                    dangerHover: '#C23B53',
                    dangerSoft: '#FCEBF0',
                },
            },
            boxShadow: {
                soft: '0 10px 30px rgba(64, 95, 138, 0.08)',
                card: '0 8px 24px rgba(52, 75, 98, 0.045)',
                blueGlow: '0 10px 24px rgba(91, 157, 249, 0.28)',
            },
            borderRadius: {
                hero: '1.75rem',
                card: '1.5rem',
                control: '0.9375rem',
            },
        },
    },

    plugins: [forms],
};

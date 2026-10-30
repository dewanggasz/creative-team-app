import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            // ── Warna: satu sumber untuk seluruh aplikasi ──────────────────
            colors: {
                mat: {
                    DEFAULT: '#0E2240', // meja biru malam (latar utama)
                    2: '#15304F',       // permukaan di atas meja (panel, dock)
                    deep: '#0B1C36',
                    night: '#081629',
                    line: 'rgba(200, 225, 255, 0.13)',
                },
                sky: {
                    DEFAULT: '#7CC4FF', // aksen biru yang menenangkan
                    soft: '#D4E9FF',
                    deep: '#3E86C9',
                },
                ivory: '#FBFAF7',       // permukaan kartu
                ink: {
                    DEFAULT: '#0E2240', // teks di atas kartu
                    2: '#465A7A',
                },
                moon: {
                    DEFAULT: '#E8F1FF', // teks di atas meja
                    2: '#A3B8D6',
                },
                gold: {
                    DEFAULT: '#FFC94A', // khusus koin & hadiah
                    deep: '#B87A12',
                    ink: '#4A2E00',
                },
                status: {
                    avail: '#5B8CFF',
                    prog: '#FF8A3D',
                    review: '#B583FF',
                    done: '#34D399',
                },
            },

            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },

            letterSpacing: {
                display: '-0.015em', // judul besar: tegas tapi tetap bernapas
                title: '-0.01em',
            },

            borderRadius: {
                card: '28px',
            },

            maxWidth: {
                hq: '1240px',
            },

            boxShadow: {
                card: '0 1px 0 rgba(255,255,255,.6) inset, 0 24px 40px -18px rgba(2,10,24,.75)',
                'card-hover': '0 1px 0 rgba(255,255,255,.6) inset, 0 34px 60px -20px rgba(2,10,24,.9)',
                float: '0 18px 40px -10px rgba(0,0,0,.6)',
            },

            transitionTimingFunction: {
                out: 'cubic-bezier(.2,.8,.2,1)',
            },
        },
    },

    // strategy 'class': input bawaan browser tidak di-reset otomatis,
    // semua gaya form datang dari komponen kita sendiri di app.css
    plugins: [forms({ strategy: 'class' })],
};
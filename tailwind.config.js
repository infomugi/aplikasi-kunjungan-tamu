import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [

        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                heading: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                ina: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
                serif: ['"Playfair Display"', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                // INA Digital Design System (IDDS) Core Palette
                idds: {
                    primary: {
                        50: '#EDF8FF',
                        100: '#D6EFFF',
                        200: '#B5E1FF',
                        300: '#85CEFF',
                        400: '#4DB4FF',
                        500: '#1F93FF',
                        600: '#0070F0',
                        700: '#0049B8', // IDDS Signature Brand Blue
                        800: '#003580',
                        900: '#002559',
                        950: '#00163B',
                    },
                    secondary: {
                        50: '#F5F6F9',
                        100: '#EAECF2',
                        200: '#D5DAE6',
                        300: '#B3BCd3',
                        400: '#8B98BC',
                        500: '#6C7AA5',
                        600: '#55628D',
                        700: '#455074',
                        800: '#3A425E',
                        900: '#1F2855', // IDDS Navy
                        950: '#151A38',
                    },
                    red: {
                        500: '#FF1800',
                        700: '#BE0000',
                    },
                    neutral: {
                        25: '#FCFCFD',
                        50: '#FAFAFA',
                        100: '#F4F4F5',
                        200: '#E4E4E7',
                        300: '#D4D4D8',
                        400: '#A1A1AA',
                        500: '#71717A',
                        600: '#52525B',
                        700: '#3F3F46',
                        800: '#27272A',
                        900: '#18181B',
                    }
                },
                // Tema layout Hostinger (hPanel)
                hpanel: {
                    dark: '#141028',
                    purple: 'rgb(var(--cms-primary-rgb, 103 61 230) / <alpha-value>)',
                    purpleHover: 'rgb(var(--cms-primary-hover-rgb, 85 43 212) / <alpha-value>)',
                    purpleLight: 'rgb(var(--cms-light-rgb, 240 236 255) / <alpha-value>)',
                    sidebar: '#F2F3F6',
                    bg: '#F8F9FB',
                    text: '#1D1E20',
                    muted: '#6D7081',
                    green: '#00B090',
                    red: '#D63163',
                },
                // Aliases for compatibility
                primary: '#0049B8',
                secondary: '#1F2855',
                // Portal Berita Jabar Istimewa
                forest: {
                    DEFAULT: '#13522D',
                    dark: '#0E3D22',
                    hover: '#1A6B3C',
                    charcoal: '#09120D',
                    card: '#111F17',
                    border: '#1D3326',
                },
                gold: {
                    DEFAULT: '#C5933A',
                    light: '#D9A84E',
                    tint: '#FBF6EC',
                },
                alabaster: '#F6F7F5',
                line: '#E4E8E3',
            }
        },
    },
    plugins: [],
};

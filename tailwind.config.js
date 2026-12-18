import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class', // Habilitar el modo oscuro en clases
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Paleta ASTREA (tomada del logotipo)
                primary: '#002756',        // Azul marino ASTREA
                primarymid: '#0B4E96',     // Azul medio (hover / enlaces)
                primarydark: '#001B3A',    // Azul profundo (footers, tarjetas oscuras)
                primarylight: '#E6EEF8',   // Azul muy claro (fondos suaves, rings)
                secondary: '#555C63',      // Gris ASTREA
                secondarylight: '#E9ECF0', // Gris claro
                gray1: '#737373',
                gray1A: '#1A1A1A',
            },
        },
    },

    plugins: [forms, typography],
};

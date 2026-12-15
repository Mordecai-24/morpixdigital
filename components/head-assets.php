<?php
/**
 * Fonts, Tailwind (CDN) and our stylesheet. Shared by the public pages and the admin area.
 */
?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Poppins:wght@500;600;700&display=swap">

    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            DEFAULT: 'var(--color-brand)',
                            dark: 'var(--color-brand-dark)',
                            tint: 'var(--color-brand-tint)',
                            text: 'var(--color-brand-text)'
                        },
                        ink: 'var(--color-ink)',
                        muted: 'var(--color-muted)',
                        line: 'var(--color-line)',
                        surface: 'var(--color-surface)'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui', 'sans-serif'],
                        body: ['"Open Sans"', 'system-ui', 'sans-serif']
                    }
                }
            }
        };
    </script>

    <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
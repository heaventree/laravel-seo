/** @type {import('tailwindcss').Config} */
module.exports = {
    // Scans the package's own views only — this stylesheet ships to
    // client sites as a static asset, so it must contain every class the
    // views use, nothing scanned from (or dependent on) the host app.
    content: ['./resources/views/**/*.blade.php'],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#eef4ff',
                    100: '#dbe6fe',
                    500: '#3b5bdb',
                    600: '#2f4bc2',
                    700: '#26399a',
                },
            },
        },
    },
    plugins: [],
};

/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.js",
    ],
    darkMode: "class",
    theme: {
        extend: {
            // Gabungkan semua kustomisasi di sini
            fontFamily: {
                sans: ["Poppins", "ui-sans-serif", "system-ui"], // Poppins sebagai font utama
                heading: ["Poppins", "ui-sans-serif", "system-ui"],
            },
            colors: {
                'dark-shrine': '#1D2225',
                'gold-leaf': '#ecc000',
                'burnt-orange': '#E06234',
            },
            boxShadow: {
                soft: "0 10px 30px rgba(0,0,0,.08)",
                glow: "0 0 24px rgba(108,99,255,.35)",
            },
            borderRadius: {
                xl2: "1.25rem" // Nama custom: xl2 -> xxl
            },
        },
    },
    plugins: [
        require("@tailwindcss/forms"),
        require("@tailwindcss/typography"),
        require("@tailwindcss/aspect-ratio"),
    ],
};

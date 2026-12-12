/** @type {import('tailwindcss').Config} */
export default {
  content: ['./resources/js/**/*.{js,jsx,ts,tsx}'],
  theme: {
    extend: {
      colors: {
        // Brand token (D6): #DA1884, applied subtly.
        brand: {
          DEFAULT: '#DA1884',
          subtle: 'rgba(218, 24, 132, 0.12)',
        },
      },
      fontFamily: {
        // Josefin Sans light, ALTA fallback (D2).
        sans: ['Josefin Sans', 'ALTA', 'sans-serif'],
      },
    },
  },
  plugins: [],
};

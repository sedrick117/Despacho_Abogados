/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './server/views/**/*.ejs',
    './frontend/js/**/*.js'
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#fff1f2',
          100: '#ffe4e6',
          500: '#e11d48',
          600: '#be123c',
          700: '#9f1239'
        }
      }
    }
  },
  plugins: []
};

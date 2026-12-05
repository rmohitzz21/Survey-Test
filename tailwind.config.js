/** @type {import('tailwindcss').Config} */
module.exports = {
  // Every file that emits utility classes must be listed, or its classes are silently dropped
  // from assets/app.css and the page renders unstyled.
  content: [
    './public/**/*.php',
    './views/**/*.php',
    './includes/portal/**/*.php',
    './public/assets/js/sp-core.js',
    './frontend/**/*.{js,css}',
  ],
  theme: { extend: {} },
  plugins: [],
}

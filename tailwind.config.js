/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './views/**/*.php',
    './includes/**/*.php',
    './admin/**/*.php',
    './auth/**/*.php',
    './install/**/*.php',
    './config/db.php',
    './error.php',
    './form_view.php',
    './quick_links.php',
    './view.php',
    './page_view.php'
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          50: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          100: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          200: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          300: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          400: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          500: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          600: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          700: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          800: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          900: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)',
          950: 'rgb(var(--primary-rgb, 37 99 235) / <alpha-value>)'
        },
        dark: {
          bg: '#09090b',
          card: '#121214',
          border: '#27272a'
        }
      },
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif']
      }
    }
  },
  plugins: [
    require('@tailwindcss/typography')
  ]
};

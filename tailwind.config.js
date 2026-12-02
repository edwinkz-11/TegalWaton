/** Konfigurasi Tailwind untuk situs publik dan panel admin. */
module.exports = {
  content: ['./*.php', './admin/**/*.php', './includes/**/*.php', './assets/js/**/*.js'],
  theme: {
    borderRadius: {
      none: '0', sm: '2px', DEFAULT: '3px', md: '4px', lg: '4px', xl: '6px', '2xl': '6px', '3xl': '6px', full: '9999px',
    },
    boxShadow: {
      none: 'none', sm: 'none', DEFAULT: 'none', md: '0 1px 2px rgba(16,24,20,.06)', lg: '0 1px 3px rgba(16,24,20,.08)',
      xl: '0 2px 6px rgba(16,24,20,.08)', '2xl': '0 2px 6px rgba(16,24,20,.08)', inner: 'none',
    },
    extend: {
      colors: { brand: { DEFAULT: '#14634e', dark: '#0f5240', deep: '#0a3d30', light: '#eef3f0' } },
      fontFamily: {
        sans: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
        serif: ['"Source Serif 4"', 'Georgia', 'serif'],
      },
    },
  },
};

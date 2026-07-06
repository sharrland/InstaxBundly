/* assets/js/core/tailwind-config.js
 * Konfigurasi token warna & spacing Tailwind, direplikasi dari desain Stitch.
 * Harus dimuat SETELAH script CDN Tailwind dan SEBELUM konten halaman.
 */
tailwind.config = {
  darkMode: "class",
  theme: {
    extend: {
      colors: {
        "surface-container": "#ebeef6",
        "primary-container": "#2196f3",
        "tertiary-container": "#db7900",
        "surface": "#f8f9ff",
        "surface-container-high": "#e5e8f0",
        "outline-variant": "#bfc7d4",
        "on-secondary-container": "#56656e",
        "primary-fixed": "#d1e4ff",
        "surface-bright": "#f8f9ff",
        "on-surface": "#181c22",
        "tertiary-fixed-dim": "#ffb77b",
        "tertiary-fixed": "#ffdcc2",
        "error": "#ba1a1a",
        "error-container": "#ffdad6",
        "on-tertiary-fixed": "#2e1500",
        "inverse-primary": "#9ecaff",
        "on-tertiary": "#ffffff",
        "tertiary": "#904d00",
        "on-surface-variant": "#404752",
        "primary-fixed-dim": "#9ecaff",
        "background": "#f8f9ff",
        "secondary-fixed-dim": "#bac9d3",
        "on-primary-fixed-variant": "#00497d",
        "on-tertiary-container": "#452200",
        "on-primary-container": "#002c4f",
        "surface-tint": "#0061a4",
        "surface-container-lowest": "#ffffff",
        "secondary": "#526069",
        "surface-container-low": "#f1f3fc",
        "on-background": "#181c22",
        "on-error-container": "#93000a",
        "primary": "#0061a4",
        "surface-dim": "#d7dae2",
        "on-secondary": "#ffffff",
        "on-primary": "#ffffff",
        "inverse-on-surface": "#eef1f9",
        "secondary-container": "#d3e2ed",
        "on-error": "#ffffff",
        "secondary-fixed": "#d6e5ef",
        "outline": "#707883",
        "surface-container-highest": "#dfe2ea",
        "surface-variant": "#dfe2ea",
        "success": "#1c8a4b",
        "success-container": "#d7f3e3"
      },
      borderRadius: { DEFAULT: "0.25rem", lg: "0.5rem", xl: "0.75rem", full: "9999px" },
      spacing: { xs: "4px", gutter: "24px", lg: "24px", "sidebar-width": "260px", sm: "12px", md: "16px", xl: "32px", base: "8px" },
      fontFamily: { sans: ["Inter", "sans-serif"] }
    }
  }
};

/* assets/js/core/base-styles.js
 * Style dasar & global -- dipakai di SEMUA halaman.
 *
 * Struktur proyek ini sengaja tidak memakai folder assets/css terpisah;
 * semua CSS kustom (di luar utility class Tailwind) hidup di file .js
 * dan disuntikkan lewat <style> saat halaman dimuat. File ini dimuat di
 * <head> (lewat layout_header.php / login.php) sebelum konten <body>
 * dirender, supaya tidak ada efek "kedip" font/ukuran ikon.
 *
 * Jangan taruh style yang cuma dipakai satu halaman di sini; taruh di
 * assets/js/pages/<nama-halaman>-styles.js supaya gampang ditemukan & diubah.
 */
(function () {
  var css = [
    'body { font-family: \'Inter\', sans-serif; }',
    '::-webkit-scrollbar { width: 8px; height: 8px; }',
    '::-webkit-scrollbar-thumb { background: #bfc7d4; border-radius: 9999px; }',
    '.material-symbols-outlined { font-variation-settings: \'FILL\' 0, \'wght\' 400, \'GRAD\' 0, \'opsz\' 24; font-size: 20px; vertical-align: middle; }',
    '.skeleton { background: linear-gradient(90deg, #ebeef6 25%, #f1f3fc 50%, #ebeef6 75%); background-size: 200% 100%; animation: shimmer 1.3s infinite; }',
    '@keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }',
    /* Lingkaran avatar berwarna: dipakai di header (semua halaman),
     * profile.php, dan settings.php. Warnanya dinamis per user, diisi
     * lewat CSS custom property --avatar-color (lihat dynamic-style.js),
     * bukan lewat property CSS penuh langsung di HTML. */
    '.avatar-circle { background-color: var(--avatar-color, #0061a4); }'
  ].join('\n');

  var style = document.createElement('style');
  style.id = 'core-base-styles';
  style.textContent = css;
  document.head.appendChild(style);
})();

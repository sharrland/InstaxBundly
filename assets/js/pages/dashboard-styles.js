/* assets/js/pages/dashboard-styles.js
 * Style yang HANYA dipakai di dashboard.php (grafik distribusi transaksi
 * & kartu ringkasan Aturan Asosiasi). Disuntikkan lewat <style> saat
 * halaman dimuat, bukan lewat file CSS terpisah (lihat core/base-styles.js
 * untuk penjelasan konvensinya).
 */
(function () {
  var css = [
    /* Batang bar chart "Distribusi Transaksi per Toko". Tingginya dinamis
     * per toko, diisi lewat CSS custom property --bar-height (lihat
     * core/dynamic-style.js). */
    '.chart-bar { height: var(--bar-height, 0%); }',
    /* Separuh lingkaran (masking) untuk kartu ringkasan "Aturan Asosiasi" */
    '.donut-half-mask { clip-path: inset(0 0 0 50%); }'
  ].join('\n');

  var style = document.createElement('style');
  style.id = 'page-dashboard-styles';
  style.textContent = css;
  document.head.appendChild(style);
})();

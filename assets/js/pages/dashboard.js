/* assets/js/pages/dashboard.js
 * Inisialisasi khusus halaman dashboard.php:
 *  - Perbarui teks "X menit/jam yang lalu" secara live setiap 30 detik, tanpa reload halaman.
 *  - Pagination untuk tabel Aktivitas Terbaru.
 * Membutuhkan core/data-table.js (initDataTable) sudah dimuat sebelumnya.
 */

function formatTimeAgo(epochMs) {
  var diff = Math.floor((Date.now() - epochMs) / 1000);
  if (diff < 60) return 'Baru saja';
  if (diff < 3600) return Math.floor(diff / 60) + ' menit yang lalu';
  if (diff < 86400) return Math.floor(diff / 3600) + ' jam yang lalu';
  if (diff < 172800) {
    var d = new Date(epochMs);
    var hh = String(d.getHours()).padStart(2, '0');
    var mm = String(d.getMinutes()).padStart(2, '0');
    return 'Kemarin, ' + hh + ':' + mm;
  }
  return Math.floor(diff / 86400) + ' hari yang lalu';
}

function refreshTimeAgo() {
  document.querySelectorAll('.js-time-ago').forEach(function (el) {
    var ts = parseInt(el.getAttribute('data-created-at'), 10);
    if (!isNaN(ts)) el.textContent = formatTimeAgo(ts);
  });
}

document.addEventListener('DOMContentLoaded', function () {
  refreshTimeAgo();
  setInterval(refreshTimeAgo, 30000);

  initDataTable({
    listId: 'listAktivitas',
    pageInfoId: 'aktivitasPageInfo',
    pagerId: 'aktivitasPager'
  });
});

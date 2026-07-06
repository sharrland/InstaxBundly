/* assets/js/pages/toko.js
 * Inisialisasi khusus halaman toko.php: pagination + filter Daftar Toko.
 * Membutuhkan core/data-table.js (initDataTable) sudah dimuat sebelumnya.
 */
document.addEventListener('DOMContentLoaded', function () {
  initDataTable({
    listId: 'listToko',
    filterInputId: 'filterToko',
    pageInfoId: 'tokoPageInfo',
    pagerId: 'tokoPager'
  });
});

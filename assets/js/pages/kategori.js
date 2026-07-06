/* assets/js/pages/kategori.js
 * Inisialisasi khusus halaman kategori.php:
 *  - switchKatProdTab(): toggle tab form & tabel antara Kategori <-> Produk
 *  - pagination + sorting untuk Daftar Kategori dan Daftar Produk
 * Membutuhkan core/data-table.js (initDataTable) sudah dimuat sebelumnya.
 */

/* tab = 'kategori' | 'produk'. Dipanggil langsung lewat atribut onclick di kategori.php. */
function switchKatProdTab(tab) {
  var katBtn = document.getElementById('tabKategoriBtn');
  var prodBtn = document.getElementById('tabProdukBtn');
  var katForm = document.getElementById('tabKategoriForm');
  var prodForm = document.getElementById('tabProdukForm');
  var katList = document.getElementById('tabKategoriList');
  var prodList = document.getElementById('tabProdukList');
  if (!katBtn || !prodBtn) return;

  var showActive = function (btn) {
    btn.classList.add('bg-white', 'shadow-sm');
    btn.classList.remove('text-on-surface-variant');
  };
  var showInactive = function (btn) {
    btn.classList.remove('bg-white', 'shadow-sm');
    btn.classList.add('text-on-surface-variant');
  };

  if (tab === 'produk') {
    if (katForm) katForm.classList.add('hidden');
    if (prodForm) prodForm.classList.remove('hidden');
    if (katList) katList.classList.add('hidden');
    if (prodList) prodList.classList.remove('hidden');
    showActive(prodBtn); showInactive(katBtn);
  } else {
    if (prodForm) prodForm.classList.add('hidden');
    if (katForm) katForm.classList.remove('hidden');
    if (prodList) prodList.classList.add('hidden');
    if (katList) katList.classList.remove('hidden');
    showActive(katBtn); showInactive(prodBtn);
  }
}

/**
 * Cascading select: <select class="js-produk-toko" data-target-kategori="idKategoriSelect">
 * Begitu toko dipilih, opsi pada <select> Kategori yang jadi targetnya
 * cuma menampilkan kategori milik toko tsb (lewat atribut data-toko-id
 * pada tiap <option>). Dipakai di form Tambah Produk & tiap modal Edit Produk,
 * karena sekarang kategori terikat ke satu toko tertentu.
 */
function filterKategoriOptionsByToko(tokoSelect) {
  var targetId = tokoSelect.getAttribute('data-target-kategori');
  var kategoriSelect = document.getElementById(targetId);
  if (!kategoriSelect) return;

  var tokoVal = tokoSelect.value;
  var options = kategoriSelect.querySelectorAll('option[data-toko-id]');
  var selectedStillVisible = false;

  options.forEach(function (opt) {
    var match = !!tokoVal && opt.getAttribute('data-toko-id') === tokoVal;
    opt.classList.toggle('hidden', !match);
    opt.hidden = !match;
    if (match && opt.selected) selectedStillVisible = true;
  });

  // Kalau kategori yang sedang terpilih sudah tidak relevan dengan toko
  // yang baru dipilih, kembalikan ke "Tanpa kategori" supaya tidak salah simpan.
  if (!selectedStillVisible) {
    kategoriSelect.value = '';
  }
}

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.js-produk-toko').forEach(function (tokoSelect) {
    filterKategoriOptionsByToko(tokoSelect);
    tokoSelect.addEventListener('change', function () {
      filterKategoriOptionsByToko(tokoSelect);
    });
  });

  initDataTable({
    listId: 'listKategori',
    filterInputId: 'filterKategori',
    tokoFilterId: 'filterKategoriToko',
    pageInfoId: 'kategoriPageInfo',
    pagerId: 'kategoriPager',
    sortButtons: [
      { btnId: 'sortJumlahDesc', key: 'jumlah', dir: -1 },
      { btnId: 'sortJumlahAsc', key: 'jumlah', dir: 1 }
    ]
  });

  initDataTable({
    listId: 'listProduk',
    filterInputId: 'filterProduk',
    tokoFilterId: 'filterProdukToko',
    pageInfoId: 'produkPageInfo',
    pagerId: 'produkPager',
    sortButtons: [
      { btnId: 'sortHargaDesc', key: 'harga', dir: -1 },
      { btnId: 'sortHargaAsc', key: 'harga', dir: 1 }
    ]
  });
});

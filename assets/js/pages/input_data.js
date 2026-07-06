/* assets/js/pages/input_data.js
 * Logika halaman Input Data: switch tab Manual/Import, drag & drop upload,
 * dan auto-isi harga default saat produk dipilih.
 */
function switchTab(tab) {
  var manualBtn = document.getElementById('tabManualBtn');
  var importBtn = document.getElementById('tabImportBtn');
  var manual = document.getElementById('tabManual');
  var importTab = document.getElementById('tabImport');
  if (tab === 'manual') {
    manual.classList.remove('hidden'); importTab.classList.add('hidden');
    manualBtn.classList.add('bg-white', 'shadow-sm'); manualBtn.classList.remove('text-on-surface-variant');
    importBtn.classList.remove('bg-white', 'shadow-sm'); importBtn.classList.add('text-on-surface-variant');
  } else {
    manual.classList.add('hidden'); importTab.classList.remove('hidden');
    importBtn.classList.add('bg-white', 'shadow-sm'); importBtn.classList.remove('text-on-surface-variant');
    manualBtn.classList.remove('bg-white', 'shadow-sm'); manualBtn.classList.add('text-on-surface-variant');
  }
}

document.addEventListener('DOMContentLoaded', function () {
  // ---- Auto isi harga & badge kategori saat memilih produk ----
  var produkSelect = document.getElementById('produkSelect');
  var hargaInput = document.getElementById('hargaInput');
  var kategoriBadge = document.getElementById('kategoriBadge');

  if (produkSelect) {
    produkSelect.addEventListener('change', function () {
      var opt = produkSelect.options[produkSelect.selectedIndex];
      var harga = opt.getAttribute('data-harga');
      var kategori = opt.getAttribute('data-kategori');
      if (harga !== null && hargaInput && (hargaInput.value === '' || hargaInput.value === '0')) {
        hargaInput.value = harga;
      }
      if (kategoriBadge) {
        kategoriBadge.textContent = kategori ? ('Kategori: ' + kategori) : '';
        kategoriBadge.classList.toggle('hidden', !kategori);
      }
    });
  }

  // ---- Saring daftar produk berdasarkan toko yang dipilih ----
  // Produk sekarang terikat ke satu toko tertentu (lihat kategori.php),
  // jadi begitu toko dipilih, opsi produk milik toko lain disembunyikan
  // supaya transaksi tidak salah mencatat produk dari toko yang berbeda.
  var tokoSelect = document.getElementById('tokoSelect');
  if (tokoSelect && produkSelect) {
    var filterProdukByToko = function () {
      var tokoVal = tokoSelect.value;
      var selectedStillVisible = !tokoVal;

      Array.prototype.forEach.call(produkSelect.querySelectorAll('option[data-toko-id]'), function (opt) {
        var match = !tokoVal || opt.getAttribute('data-toko-id') === tokoVal;
        opt.classList.toggle('hidden', !match);
        opt.hidden = !match;
        opt.disabled = !match;
        if (match && opt.selected) selectedStillVisible = true;
      });

      // Sembunyikan <optgroup> yang semua opsinya tidak cocok, biar tidak
      // muncul judul kategori kosong tanpa produk di bawahnya.
      Array.prototype.forEach.call(produkSelect.querySelectorAll('optgroup'), function (group) {
        var visibleCount = group.querySelectorAll('option:not(.hidden)').length;
        group.classList.toggle('hidden', visibleCount === 0);
        group.hidden = visibleCount === 0;
      });

      if (!selectedStillVisible) {
        produkSelect.value = '';
        if (kategoriBadge) kategoriBadge.classList.add('hidden');
      }
    };

    filterProdukByToko();
    tokoSelect.addEventListener('change', filterProdukByToko);
  }

  // ---- Drag & drop import (multi-file) ----
  var dropZone = document.getElementById('dropZone');
  var fileListWrap = document.getElementById('fileListWrap');
  var fileInput = document.getElementById('fileInput');
  var importForm = document.getElementById('importForm');

  if (!dropZone || !fileInput || !importForm) return;

  var selectedFiles = []; // Array<File>, sumber kebenaran untuk daftar file terpilih

  function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
  }

  // Sinkronkan array JS ke FileList asli pada <input type=file> agar tetap konsisten
  function syncFileInput() {
    var dt = new DataTransfer();
    selectedFiles.forEach(function (f) { dt.items.add(f); });
    fileInput.files = dt.files;
  }

  function renderFileList() {
    if (!selectedFiles.length) {
      fileListWrap.innerHTML = '';
      fileListWrap.classList.add('hidden');
      fileListWrap.classList.remove('flex');
      return;
    }
    fileListWrap.classList.remove('hidden');
    fileListWrap.classList.add('flex');
    fileListWrap.innerHTML = selectedFiles.map(function (f, idx) {
      var safeName = f.name.replace(/</g, '&lt;').replace(/>/g, '&gt;');
      return '' +
        '<div class="flex items-center justify-between gap-3 bg-surface-container-low rounded-lg px-3 py-2">' +
          '<div class="flex items-center gap-2 min-w-0">' +
            '<span class="material-symbols-outlined text-primary !text-lg shrink-0">description</span>' +
            '<div class="min-w-0 text-left">' +
              '<p class="text-sm font-semibold truncate">' + safeName + '</p>' +
              '<p class="text-xs text-on-surface-variant">' + formatFileSize(f.size) + '</p>' +
            '</div>' +
          '</div>' +
          '<button type="button" class="btn-remove-file shrink-0 w-6 h-6 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high hover:text-error transition-colors" data-index="' + idx + '" aria-label="Hapus file">' +
            '<span class="material-symbols-outlined !text-base">close</span>' +
          '</button>' +
        '</div>';
    }).join('');

    fileListWrap.querySelectorAll('.btn-remove-file').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var idx = parseInt(btn.getAttribute('data-index'), 10);
        selectedFiles.splice(idx, 1);
        syncFileInput();
        renderFileList();
      });
    });
  }

  function addFiles(fileList) {
    Array.prototype.forEach.call(fileList, function (f) {
      var dup = selectedFiles.some(function (sf) { return sf.name === f.name && sf.size === f.size; });
      if (!dup) selectedFiles.push(f);
    });
    syncFileInput();
    renderFileList();
  }

  dropZone.addEventListener('click', function (e) {
    if (e.target.closest('button')) return; // jangan buka file picker saat klik tombol di dalam dropzone
    fileInput.click();
  });
  dropZone.addEventListener('dragover', function (e) { e.preventDefault(); dropZone.classList.add('border-primary'); });
  dropZone.addEventListener('dragleave', function () { dropZone.classList.remove('border-primary'); });
  dropZone.addEventListener('drop', function (e) {
    e.preventDefault();
    dropZone.classList.remove('border-primary');
    if (e.dataTransfer.files.length) addFiles(e.dataTransfer.files);
  });
  fileInput.addEventListener('change', function () {
    if (fileInput.files.length) addFiles(fileInput.files);
  });

  importForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    var resultBox = document.getElementById('importResult');
    var btn = document.getElementById('btnImport');

    if (!selectedFiles.length) {
      resultBox.innerHTML = '<p class="text-error text-xs mt-2">Pilih minimal satu file terlebih dahulu.</p>';
      return;
    }

    btn.disabled = true;
    resultBox.innerHTML = '';

    // Import berurutan per file — endpoint backend tetap sama (satu file per request),
    // hasil setiap file diakumulasikan untuk ditampilkan sebagai satu ringkasan.
    var totalImported = 0, totalSkipped = 0, errors = [];

    for (var i = 0; i < selectedFiles.length; i++) {
      var f = selectedFiles[i];
      btn.innerHTML = '<span class="material-symbols-outlined !text-base animate-spin">progress_activity</span> Mengimpor (' + (i + 1) + '/' + selectedFiles.length + ')...';

      var formData = new FormData();
      formData.append('file', f);

      try {
        const res = await fetch('api/import_data.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.ok) {
          totalImported += data.imported;
          totalSkipped += data.skipped;
        } else {
          errors.push(f.name + ': ' + data.message);
        }
      } catch (err) {
        errors.push(f.name + ': ' + err);
      }
    }

    var html = '';
    if (totalImported > 0) {
      html += '<div class="mt-3 px-3 py-2 rounded-lg bg-success-container text-success text-xs font-semibold">' +
        'Berhasil! ' + totalImported + ' baris diimpor dari ' + selectedFiles.length + ' file' +
        (totalSkipped > 0 ? (', ' + totalSkipped + ' baris dilewati (data tidak lengkap).') : '.') +
        '</div>';
      if (window.showToast) {
        showToast(totalImported + ' baris berhasil diimpor dari ' + selectedFiles.length + ' file.', 'success');
      }
    }
    if (errors.length) {
      html += '<div class="mt-2 px-3 py-2 rounded-lg bg-error-container text-error text-xs font-semibold">' +
        'Gagal pada ' + errors.length + ' file: ' + errors.join('; ') +
        '</div>';
      if (window.showToast) {
        showToast('Gagal mengimpor ' + errors.length + ' file. Lihat detail di bawah.', 'error');
      }
    }
    resultBox.innerHTML = html;

    btn.disabled = false;
    btn.innerHTML = '<span class="material-symbols-outlined !text-base">play_arrow</span> Mulai Import';

    if (totalImported > 0) {
      setTimeout(function () { window.location.reload(); }, 1500);
    }
  });
});

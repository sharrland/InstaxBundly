/* assets/js/core/data-table.js
 * Controller tabel generik: search filter + sort kolom + pagination (client-side).
 * Dipakai bersama oleh Daftar Toko, Daftar Kategori, Daftar Produk, dan
 * Aktivitas Terbaru di dashboard.
 *
 * initDataTable(opts) dengan opts = {
 *   listId:        id <tbody> berisi baris data (tiap baris <tr data-row data-filter-name="..">)
 *   filterInputId: id input pencarian teks (opsional)
 *   tokoFilterId:  id <select> filter per toko (opsional), diisi value = id
 *                  toko. Baris data harus punya atribut data-toko-id="<id>"
 *                  berisi id toko pemilik baris tsb (exact match).
 *   pageInfoId:    id elemen teks "Menampilkan X–Y dari Z data"
 *   pagerId:       id container tombol Previous/nomor halaman/Next
 *   pageSize:      jumlah baris per halaman. Kalau tidak diisi, otomatis
 *                  memakai nilai "Item per Halaman" dari menu Pengaturan
 *                  (lihat getConfiguredPageSize di bawah), dengan fallback 10.
 *   sortButtons:   [{ btnId, key, dir }] -> tombol header kolom yang bisa disortir.
 *                  dir: 1 = urut naik (kecil->besar), -1 = urut turun (besar->kecil).
 *                  Baris data harus punya atribut data-sort-<key> berisi nilai numerik.
 * }
 */

/**
 * Ambil nilai "Item per Halaman" yang dikonfigurasi di menu Pengaturan.
 * Nilainya dititipkan lewat atribut data-items-per-page pada <body>
 * (diisi oleh layout_header.php dari get_setting('items_per_page')),
 * supaya semua tabel client-side (Toko, Kategori, Produk, Aktivitas
 * Terbaru) konsisten mengikuti satu pengaturan yang sama.
 */
function getConfiguredPageSize(fallback) {
  var raw = parseInt(document.body.getAttribute('data-items-per-page'), 10);
  return (raw && raw > 0) ? raw : (fallback || 10);
}

function initDataTable(opts) {
  var list = document.getElementById(opts.listId);
  if (!list) return;

  var pageSize = opts.pageSize || getConfiguredPageSize(10);
  var allRows = Array.prototype.slice.call(list.querySelectorAll('tr[data-row]'));
  var state = { sortKey: null, sortDir: 1, page: 1 };

  function getFiltered() {
    var q = '';
    if (opts.filterInputId) {
      var input = document.getElementById(opts.filterInputId);
      q = input ? input.value.trim().toLowerCase() : '';
    }

    var tokoVal = '';
    if (opts.tokoFilterId) {
      var tokoSelect = document.getElementById(opts.tokoFilterId);
      tokoVal = tokoSelect ? tokoSelect.value.trim() : '';
    }

    return allRows.filter(function (r) {
      var matchesText = !q || (r.getAttribute('data-filter-name') || '').indexOf(q) !== -1;
      if (!matchesText) return false;

      if (tokoVal && r.getAttribute('data-toko-id') !== tokoVal) return false;

      return true;
    });
  }

  function render() {
    var rows = getFiltered();

    if (state.sortKey) {
      rows.sort(function (a, b) {
        var av = parseFloat(a.getAttribute('data-sort-' + state.sortKey)) || 0;
        var bv = parseFloat(b.getAttribute('data-sort-' + state.sortKey)) || 0;
        return (av - bv) * state.sortDir;
      });
    }

    var total = rows.length;
    var totalPages = Math.max(1, Math.ceil(total / pageSize));
    if (state.page > totalPages) state.page = totalPages;
    if (state.page < 1) state.page = 1;

    // PENTING: menambah/menghapus class "hidden" saja tidak mengubah urutan
    // tampilan baris, karena elemen <tr> tetap pada posisi DOM aslinya.
    // Supaya sorting benar-benar terlihat, baris harus dipindah ulang di DOM
    // sesuai urutan hasil sort, dengan menyisipkannya tepat sebelum baris
    // "empty state" (jika ada) agar baris tersebut tetap berada paling akhir.
    var emptyRow = list.querySelector('[data-empty-row]');
    rows.forEach(function (r) {
      if (emptyRow) {
        list.insertBefore(r, emptyRow);
      } else {
        list.appendChild(r);
      }
    });

    // Sembunyikan semua baris data dulu
    allRows.forEach(function (r) { r.classList.add('hidden'); });

    var start = (state.page - 1) * pageSize;
    var pageRows = rows.slice(start, start + pageSize);
    pageRows.forEach(function (r, idx) {
      r.classList.remove('hidden');
      var noCell = r.querySelector('[data-no-cell]');
      if (noCell) noCell.textContent = start + idx + 1;
    });

    // Baris "tidak ada hasil" (hanya tampil jika ada data master tapi filter tidak cocok)
    if (emptyRow) {
      emptyRow.classList.toggle('hidden', !(allRows.length > 0 && total === 0));
    }

    // Info "Menampilkan X-Y dari Z data"
    var infoEl = document.getElementById(opts.pageInfoId);
    if (infoEl) {
      if (total === 0) {
        infoEl.textContent = 'Menampilkan 0 dari 0 data';
      } else {
        var endIdx = Math.min(start + pageSize, total);
        infoEl.textContent = 'Menampilkan ' + (start + 1) + '\u2013' + endIdx + ' dari ' + total + ' data';
      }
    }

    // Kontrol pagination: Previous, nomor halaman, Next
    var pagerEl = document.getElementById(opts.pagerId);
    if (pagerEl) {
      var btnBase = 'px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors';
      var html = '';
      html += '<button type="button" data-page-action="prev" class="' + btnBase + ' border border-outline-variant ' +
        (state.page <= 1 ? 'opacity-40 pointer-events-none' : 'hover:bg-surface-container-low') + '">Previous</button>';

      for (var p = 1; p <= totalPages; p++) {
        html += '<button type="button" data-page-action="goto" data-page="' + p + '" class="' + btnBase + ' w-8 text-center ' +
          (p === state.page ? 'bg-primary text-on-primary' : 'border border-outline-variant hover:bg-surface-container-low') + '">' + p + '</button>';
      }

      html += '<button type="button" data-page-action="next" class="' + btnBase + ' border border-outline-variant ' +
        (state.page >= totalPages ? 'opacity-40 pointer-events-none' : 'hover:bg-surface-container-low') + '">Next</button>';

      pagerEl.innerHTML = html;
      pagerEl.querySelectorAll('[data-page-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var act = btn.getAttribute('data-page-action');
          if (act === 'prev') state.page -= 1;
          else if (act === 'next') state.page += 1;
          else state.page = parseInt(btn.getAttribute('data-page'), 10);
          render();
        });
      });
    }
  }

  // Tombol sort kolom: tiap tombol punya arah eksplisit (dir: 1 = kecil->besar, -1 = besar->kecil)
  function highlightSortButtons(activeBtnId) {
    (opts.sortButtons || []).forEach(function (o) {
      var el = document.getElementById(o.btnId);
      if (!el) return;
      var isActive = o.btnId === activeBtnId;
      el.classList.toggle('text-primary', isActive);
      el.classList.toggle('text-on-surface-variant', !isActive);
    });
  }

  (opts.sortButtons || []).forEach(function (sb) {
    var btn = document.getElementById(sb.btnId);
    if (!btn) return;
    btn.addEventListener('click', function () {
      state.sortKey = sb.key;
      state.sortDir = sb.dir;
      state.page = 1;
      highlightSortButtons(sb.btnId);
      render();
    });
  });

  // Search filter
  if (opts.filterInputId) {
    var input = document.getElementById(opts.filterInputId);
    if (input) {
      input.addEventListener('input', function () {
        state.page = 1;
        render();
      });
    }
  }

  // Filter dropdown per toko
  if (opts.tokoFilterId) {
    var tokoSelect = document.getElementById(opts.tokoFilterId);
    if (tokoSelect) {
      tokoSelect.addEventListener('change', function () {
        state.page = 1;
        render();
      });
    }
  }

  render();
}

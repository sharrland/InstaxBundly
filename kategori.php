<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'Kelola Master Kategori dan Produk';
$activeMenu = 'kategori';

require_login();
$pdo = get_db();

$message = null; $messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---------- KATEGORI ----------
    if ($action === 'add_kategori' && !can('add')) {
        $message = 'Anda tidak memiliki izin untuk menambah kategori.'; $messageType = 'error';
    } elseif ($action === 'add_kategori') {
        $nama = trim($_POST['nama'] ?? '');
        $tokoId = (int) ($_POST['toko_id'] ?? 0) ?: null;
        if ($nama === '' || !$tokoId) {
            $message = 'Nama kategori dan toko wajib diisi.'; $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO kategori (nama, toko_id) VALUES (?, ?)");
                $stmt->execute([$nama, $tokoId]);
                log_activity("Kategori baru ditambahkan: {$nama}", 'Manajemen Kategori', 'Sukses');
                $message = "Kategori \"{$nama}\" berhasil ditambahkan.";
            } catch (Throwable $e) {
                $message = 'Kategori dengan nama tersebut sudah ada di toko yang dipilih.'; $messageType = 'error';
            }
        }
    }

    if ($action === 'edit_kategori' && !can('edit')) {
        $message = 'Anda tidak memiliki izin untuk mengubah kategori.'; $messageType = 'error';
    } elseif ($action === 'edit_kategori') {
        $id = (int) $_POST['id'];
        $namaBaru = trim($_POST['nama'] ?? '');
        $tokoId = (int) ($_POST['toko_id'] ?? 0) ?: null;

        $stmt = $pdo->prepare("SELECT nama FROM kategori WHERE id = ?");
        $stmt->execute([$id]);
        $namaLama = $stmt->fetchColumn();

        if ($namaLama && $namaBaru !== '' && $tokoId) {
            try {
                $pdo->prepare("UPDATE kategori SET nama = ?, toko_id = ? WHERE id = ?")->execute([$namaBaru, $tokoId, $id]);
                if ($namaBaru !== $namaLama) {
                    $pdo->prepare("UPDATE transaksi SET kategori = ? WHERE kategori = ?")->execute([$namaBaru, $namaLama]);
                }
                log_activity("Kategori diperbarui: {$namaLama} -> {$namaBaru}", 'Manajemen Kategori', 'Sukses');
                $message = "Kategori \"{$namaBaru}\" berhasil disimpan.";
            } catch (Throwable $e) {
                $message = 'Gagal menyimpan: nama kategori tersebut mungkin sudah dipakai di toko yang sama.'; $messageType = 'error';
            }
        } else {
            $message = 'Nama kategori dan toko wajib diisi.'; $messageType = 'error';
        }
    }

    if ($action === 'delete_kategori' && !can('delete')) {
        $message = 'Anda tidak memiliki izin untuk menghapus kategori.'; $messageType = 'error';
    } elseif ($action === 'delete_kategori') {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare("SELECT nama FROM kategori WHERE id = ?");
        $stmt->execute([$id]);
        $nama = $stmt->fetchColumn();
        $pdo->prepare("UPDATE produk SET kategori_id = NULL WHERE kategori_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM kategori WHERE id = ?")->execute([$id]);
        log_activity("Kategori dihapus: {$nama}", 'Manajemen Kategori', 'Sukses');
        $message = "Kategori \"{$nama}\" dihapus. Produk terkait dipindahkan ke status tanpa kategori.";
    }

    // ---------- PRODUK ----------
    if ($action === 'add_produk' && !can('add')) {
        $message = 'Anda tidak memiliki izin untuk menambah produk.'; $messageType = 'error';
    } elseif ($action === 'add_produk') {
        $nama = trim($_POST['nama'] ?? '');
        $tokoId = (int) ($_POST['toko_id'] ?? 0) ?: null;
        $katId = (int) ($_POST['kategori_id'] ?? 0) ?: null;
        $harga = max(0, min(PRODUK_HARGA_MAX, (int) ($_POST['harga_default'] ?? 0)));
        if ($nama === '' || !$tokoId) {
            $message = 'Nama produk dan toko wajib diisi.'; $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO produk (nama, kategori_id, toko_id, harga_default) VALUES (?, ?, ?, ?)");
                $stmt->execute([normalize_title($nama), $katId, $tokoId, $harga]);
                log_activity("Produk baru ditambahkan: {$nama}", 'Manajemen Produk', 'Sukses');
                $message = "Produk \"{$nama}\" berhasil ditambahkan.";
            } catch (Throwable $e) {
                $message = 'Produk dengan nama tersebut sudah ada di toko yang dipilih.'; $messageType = 'error';
            }
        }
    }

    if ($action === 'edit_produk' && !can('edit')) {
        $message = 'Anda tidak memiliki izin untuk mengubah produk.'; $messageType = 'error';
    } elseif ($action === 'edit_produk') {
        $id = (int) $_POST['id'];
        $namaBaru = trim($_POST['nama'] ?? '');
        $tokoId = (int) ($_POST['toko_id'] ?? 0) ?: null;
        $katId = (int) ($_POST['kategori_id'] ?? 0) ?: null;
        $hargaRaw = (int) ($_POST['harga_default'] ?? 0);
        $harga = max(0, min(PRODUK_HARGA_MAX, $hargaRaw));

        $stmt = $pdo->prepare("SELECT nama FROM produk WHERE id = ?");
        $stmt->execute([$id]);
        $namaLama = $stmt->fetchColumn();

        if ($namaLama && $namaBaru !== '' && $tokoId) {
            try {
                $namaBaruNormal = normalize_title($namaBaru);
                $pdo->prepare("UPDATE produk SET nama = ?, kategori_id = ?, toko_id = ?, harga_default = ? WHERE id = ?")
                    ->execute([$namaBaruNormal, $katId, $tokoId, $harga, $id]);
                if ($namaBaruNormal !== $namaLama) {
                    $pdo->prepare("UPDATE transaksi SET nama_produk = ? WHERE nama_produk = ?")->execute([$namaBaruNormal, $namaLama]);
                }
                log_activity("Produk diperbarui: {$namaLama} -> {$namaBaruNormal}", 'Manajemen Produk', 'Sukses');
                $message = "Produk \"{$namaBaruNormal}\" berhasil disimpan.";
            } catch (Throwable $e) {
                $message = 'Gagal menyimpan: nama produk tersebut mungkin sudah dipakai di toko yang sama.'; $messageType = 'error';
            }
        } else {
            $message = 'Nama produk dan toko wajib diisi.'; $messageType = 'error';
        }
    }

    if ($action === 'delete_produk' && !can('delete')) {
        $message = 'Anda tidak memiliki izin untuk menghapus produk.'; $messageType = 'error';
    } elseif ($action === 'delete_produk') {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare("SELECT nama FROM produk WHERE id = ?");
        $stmt->execute([$id]);
        $nama = $stmt->fetchColumn();
        $pdo->prepare("DELETE FROM produk WHERE id = ?")->execute([$id]);
        log_activity("Produk dihapus: {$nama}", 'Manajemen Produk', 'Sukses');
        $message = "Produk \"{$nama}\" dihapus dari master data (data transaksi historis tetap tersimpan).";
    }
}

$kategoriRows = get_kategori_rows();
$produkRows = get_produk_rows();
$tokoRows = get_toko_rows();

require __DIR__ . '/includes/layout_header.php';
?>

<!-- ====== FORM INPUT (satu kontainer, tabs Kategori/Produk) ====== -->
<div class="bg-white rounded-xl border border-outline-variant/60 p-lg mb-lg">
  <div class="flex gap-2 mb-md bg-surface-container-low rounded-lg p-1 max-w-md">
    <button type="button" id="tabKategoriBtn" onclick="switchKatProdTab('kategori')" class="flex-1 py-2 rounded-lg text-sm font-semibold bg-white shadow-sm flex items-center justify-center gap-1.5">
      <span class="material-symbols-outlined !text-base">category</span> Kategori
    </button>
    <button type="button" id="tabProdukBtn" onclick="switchKatProdTab('produk')" class="flex-1 py-2 rounded-lg text-sm font-semibold text-on-surface-variant flex items-center justify-center gap-1.5">
      <span class="material-symbols-outlined !text-base">inventory_2</span> Produk
    </button>
  </div>

  <!-- ====== TAB: FORM KATEGORI ====== -->
  <div id="tabKategoriForm">
    <?php if (can('add')): ?>
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">new_label</span> Tambah Kategori</h3>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:items-end">
      <input type="hidden" name="action" value="add_kategori">
      <div>
        <label class="block text-xs font-semibold mb-1">Nama Kategori *</label>
        <input type="text" name="nama" required maxlength="80" placeholder="cth. Aksesoris" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1">Toko *</label>
        <select name="toko_id" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
          <option value="">— Pilih toko —</option>
          <?php foreach ($tokoRows as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold text-sm hover:opacity-90">Tambah Kategori</button>
    </form>
    <?php else: ?>
      <p class="text-sm text-on-surface-variant py-2">Anda tidak memiliki izin untuk menambah kategori. Gunakan tab di atas untuk beralih melihat Daftar Produk.</p>
    <?php endif; ?>
  </div>

  <!-- ====== TAB: FORM PRODUK ====== -->
  <div id="tabProdukForm" class="hidden">
    <?php if (can('add')): ?>
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">add_box</span> Tambah Produk</h3>
    <form method="post" class="flex flex-col gap-4">
      <input type="hidden" name="action" value="add_produk">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold mb-1">Nama Produk *</label>
          <input type="text" name="nama" required maxlength="120" placeholder="cth. Instax Mini 12" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Toko *</label>
          <select name="toko_id" required class="js-produk-toko w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white" data-target-kategori="addProdukKategori">
            <option value="">— Pilih toko —</option>
            <?php foreach ($tokoRows as $t): ?>
              <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-semibold mb-1">Kategori</label>
          <select id="addProdukKategori" name="kategori_id" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
            <option value="">Pilih toko dahulu</option>
            <?php foreach ($kategoriRows as $k): ?>
              <option value="<?= $k['id'] ?>" data-toko-id="<?= (int) $k['toko_id'] ?>" class="hidden" hidden><?= htmlspecialchars($k['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Harga Default (Rp)</label>
          <input type="number" name="harga_default" min="0" max="<?= PRODUK_HARGA_MAX ?>" value="0" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
      </div>
      <div>
        <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold text-sm hover:opacity-90">Tambah Produk</button>
      </div>
    </form>
    <?php else: ?>
      <p class="text-sm text-on-surface-variant py-2">Anda tidak memiliki izin untuk menambah produk. Gunakan tab di atas untuk beralih melihat Daftar Kategori.</p>
    <?php endif; ?>
  </div>
</div>

<!-- ====== TABEL KATEGORI ====== -->
<div id="tabKategoriList" class="bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
  <div class="px-lg py-md border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
    <h3 class="font-bold">Daftar Kategori <span class="text-xs font-normal text-on-surface-variant">(<?= count($kategoriRows) ?>)</span></h3>
    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
      <select id="filterKategoriToko" class="border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
        <option value="">Semua Toko</option>
        <?php foreach ($tokoRows as $t): ?>
          <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="relative flex-1 sm:w-64 sm:flex-none">
        <span class="material-symbols-outlined !text-base text-on-surface-variant absolute left-2.5 top-1/2 -translate-y-1/2">search</span>
        <input type="text" id="filterKategori" placeholder="Filter kategori..." class="w-full border border-outline-variant rounded-lg pl-8 pr-3 py-2 text-sm">
      </div>
    </div>
  </div>
  <?php $showAksiKategori = can('edit') || can('delete'); ?>
  <div class="overflow-x-auto pr-lg">
    <table class="w-full text-sm min-w-[680px]">
      <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
        <tr>
          <th class="text-left px-lg py-2 font-semibold">No</th>
          <th class="text-left px-lg py-2 font-semibold">Kategori</th>
          <th class="text-left px-lg py-2 font-semibold">Nama Toko</th>
          <th class="text-left px-lg py-2 font-semibold">
            <div class="inline-flex items-center gap-1.5">
              <span>Jumlah Produk</span>
              <span class="inline-flex items-center gap-0.5">
                <button type="button" id="sortJumlahDesc" title="Urutkan terbanyak ke tersedikit" class="text-on-surface-variant hover:text-primary"><span class="material-symbols-outlined !text-sm">arrow_upward</span></button>
                <button type="button" id="sortJumlahAsc" title="Urutkan tersedikit ke terbanyak" class="text-on-surface-variant hover:text-primary"><span class="material-symbols-outlined !text-sm">arrow_downward</span></button>
              </span>
            </div>
          </th>
          <?php if ($showAksiKategori): ?><th class="text-left px-lg py-2 font-semibold">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody id="listKategori">
        <?php if (empty($kategoriRows)): ?>
          <tr><td colspan="<?= $showAksiKategori ? 5 : 4 ?>" class="px-lg py-10 text-center text-on-surface-variant">Belum ada data kategori.</td></tr>
        <?php endif; ?>
        <?php $noKat = 1; ?>
        <?php foreach ($kategoriRows as $k): ?>
          <tr data-row data-filter-name="<?= htmlspecialchars(mb_strtolower($k['nama'])) ?>" data-sort-jumlah="<?= (int) $k['jumlah_produk'] ?>" data-toko-id="<?= (int) $k['toko_id'] ?>" class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
            <td class="px-lg py-3 text-on-surface-variant" data-no-cell><?= $noKat++ ?></td>
            <td class="px-lg py-3 font-semibold"><?= htmlspecialchars($k['nama']) ?></td>
            <td class="px-lg py-3 text-on-surface-variant"><?= $k['toko_nama'] ? htmlspecialchars($k['toko_nama']) : '<span class="italic">Tanpa toko</span>' ?></td>
            <td class="px-lg py-3 text-on-surface-variant"><?= $k['jumlah_produk'] ?></td>
            <?php if ($showAksiKategori): ?>
            <td class="px-lg py-3">
              <div class="flex items-center gap-3">
                <?php if (can('edit')): ?>
                  <button type="button" onclick="openModal('editKategoriModal<?= $k['id'] ?>')" class="text-primary" title="Edit"><span class="material-symbols-outlined !text-base">edit</span></button>
                <?php endif; ?>
                <?php if (can('delete')): ?>
                  <form method="post" onsubmit="return confirm('Hapus kategori <?= htmlspecialchars($k['nama']) ?>?');" class="inline">
                    <input type="hidden" name="action" value="delete_kategori">
                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                    <button class="text-error" title="Hapus"><span class="material-symbols-outlined !text-base">delete</span></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <tr data-empty-row class="hidden"><td colspan="<?= $showAksiKategori ? 5 : 4 ?>" class="px-lg py-10 text-center text-on-surface-variant">Tidak ada kategori yang cocok dengan filter.</td></tr>
      </tbody>
    </table>
  </div>
  <div class="px-lg py-md border-t border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
    <span id="kategoriPageInfo" class="text-xs text-on-surface-variant"></span>
    <div id="kategoriPager" class="flex items-center gap-1.5"></div>
  </div>
</div>

<!-- ====== TABEL PRODUK ====== -->
<div id="tabProdukList" class="hidden bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
  <div class="px-lg py-md border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
    <h3 class="font-bold">Daftar Produk <span class="text-xs font-normal text-on-surface-variant">(<?= count($produkRows) ?>)</span></h3>
    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
      <select id="filterProdukToko" class="border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
        <option value="">Semua Toko</option>
        <?php foreach ($tokoRows as $t): ?>
          <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="relative flex-1 sm:w-64 sm:flex-none">
        <span class="material-symbols-outlined !text-base text-on-surface-variant absolute left-2.5 top-1/2 -translate-y-1/2">search</span>
        <input type="text" id="filterProduk" placeholder="Filter produk..." class="w-full border border-outline-variant rounded-lg pl-8 pr-3 py-2 text-sm">
      </div>
    </div>
  </div>
  <?php $showAksiProduk = can('edit') || can('delete'); ?>
  <div class="overflow-x-auto pr-lg">
    <table class="w-full text-sm min-w-[780px]">
      <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
        <tr>
          <th class="text-left px-lg py-2 font-semibold">No</th>
          <th class="text-left px-lg py-2 font-semibold">Nama Produk</th>
          <th class="text-left px-lg py-2 font-semibold">Nama Toko</th>
          <th class="text-left px-lg py-2 font-semibold">Kategori</th>
          <th class="text-left px-lg py-2 font-semibold">
            <div class="inline-flex items-center gap-1.5">
              <span>Harga</span>
              <span class="inline-flex items-center gap-0.5">
                <button type="button" id="sortHargaDesc" title="Urutkan tertinggi ke terendah" class="text-on-surface-variant hover:text-primary"><span class="material-symbols-outlined !text-sm">arrow_upward</span></button>
                <button type="button" id="sortHargaAsc" title="Urutkan terendah ke tertinggi" class="text-on-surface-variant hover:text-primary"><span class="material-symbols-outlined !text-sm">arrow_downward</span></button>
              </span>
            </div>
          </th>
          <?php if ($showAksiProduk): ?><th class="text-left px-lg py-2 font-semibold">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody id="listProduk">
        <?php if (empty($produkRows)): ?>
          <tr><td colspan="<?= $showAksiProduk ? 6 : 5 ?>" class="px-lg py-10 text-center text-on-surface-variant">Belum ada data produk.</td></tr>
        <?php endif; ?>
        <?php
        $kategoriMap = [];
        foreach ($kategoriRows as $k) { $kategoriMap[(int) $k['id']] = $k['nama']; }
        ?>
        <?php $noProd = 1; ?>
        <?php foreach ($produkRows as $p): ?>
          <tr data-row data-filter-name="<?= htmlspecialchars(mb_strtolower($p['nama'])) ?>" data-sort-harga="<?= (int) $p['harga_default'] ?>" data-toko-id="<?= (int) $p['toko_id'] ?>" class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
            <td class="px-lg py-3 text-on-surface-variant" data-no-cell><?= $noProd++ ?></td>
            <td class="px-lg py-3 font-semibold"><?= htmlspecialchars($p['nama']) ?></td>
            <td class="px-lg py-3 text-on-surface-variant"><?= $p['toko_nama'] ? htmlspecialchars($p['toko_nama']) : '<span class="italic">Tanpa toko</span>' ?></td>
            <td class="px-lg py-3 text-on-surface-variant"><?= htmlspecialchars($kategoriMap[(int) $p['kategori_id']] ?? 'Tanpa kategori') ?></td>
            <td class="px-lg py-3 text-on-surface-variant">Rp <?= number_format((int) $p['harga_default'], 0, ',', '.') ?></td>
            <?php if ($showAksiProduk): ?>
            <td class="px-lg py-3">
              <div class="flex items-center gap-3">
                <?php if (can('edit')): ?>
                  <button type="button" onclick="openModal('editProdukModal<?= $p['id'] ?>')" class="text-primary" title="Edit"><span class="material-symbols-outlined !text-base">edit</span></button>
                <?php endif; ?>
                <?php if (can('delete')): ?>
                  <form method="post" onsubmit="return confirm('Hapus produk <?= htmlspecialchars($p['nama']) ?>?');" class="inline">
                    <input type="hidden" name="action" value="delete_produk">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button class="text-error" title="Hapus"><span class="material-symbols-outlined !text-base">delete</span></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <tr data-empty-row class="hidden"><td colspan="<?= $showAksiProduk ? 6 : 5 ?>" class="px-lg py-10 text-center text-on-surface-variant">Tidak ada produk yang cocok dengan filter.</td></tr>
      </tbody>
    </table>
  </div>
  <div class="px-lg py-md border-t border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
    <span id="produkPageInfo" class="text-xs text-on-surface-variant"></span>
    <div id="produkPager" class="flex items-center gap-1.5"></div>
  </div>
</div>

<!-- ====== MODAL EDIT KATEGORI (satu per baris) ====== -->
<?php if (can('edit')): ?>
<?php foreach ($kategoriRows as $k): ?>
  <div id="editKategoriModal<?= $k['id'] ?>" class="modal-overlay hidden fixed inset-0 bg-black/50 z-50 items-center justify-center p-4" onclick="if(event.target===this) closeModal('editKategoriModal<?= $k['id'] ?>')">
    <div class="bg-white rounded-xl w-full max-w-md shadow-xl" onclick="event.stopPropagation()">
      <div class="px-lg py-md border-b border-outline-variant/60 flex items-center justify-between">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">edit</span> Edit Kategori</h3>
        <button type="button" onclick="closeModal('editKategoriModal<?= $k['id'] ?>')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
      </div>
      <form method="post" class="p-lg flex flex-col gap-4">
        <input type="hidden" name="action" value="edit_kategori">
        <input type="hidden" name="id" value="<?= $k['id'] ?>">
        <div>
          <label class="block text-xs font-semibold mb-1">Nama Kategori *</label>
          <input type="text" name="nama" required maxlength="80" value="<?= htmlspecialchars($k['nama']) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Toko *</label>
          <select name="toko_id" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
            <option value="">— Pilih toko —</option>
            <?php foreach ($tokoRows as $t): ?>
              <option value="<?= $t['id'] ?>" <?= (int) $k['toko_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex items-center gap-3 pt-2">
          <button class="bg-primary text-on-primary rounded-lg px-6 py-2.5 font-semibold text-sm hover:opacity-90 flex items-center gap-2">
            <span class="material-symbols-outlined !text-base">save</span> Simpan Perubahan
          </button>
          <button type="button" onclick="closeModal('editKategoriModal<?= $k['id'] ?>')" class="px-6 py-2.5 rounded-lg border border-outline-variant text-sm font-semibold hover:bg-surface-container-low">Batal</button>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php endif; ?>

<!-- ====== MODAL EDIT PRODUK (satu per baris) ====== -->
<?php if (can('edit')): ?>
<?php foreach ($produkRows as $p): ?>
  <div id="editProdukModal<?= $p['id'] ?>" class="modal-overlay hidden fixed inset-0 bg-black/50 z-50 items-center justify-center p-4" onclick="if(event.target===this) closeModal('editProdukModal<?= $p['id'] ?>')">
    <div class="bg-white rounded-xl w-full max-w-md shadow-xl" onclick="event.stopPropagation()">
      <div class="px-lg py-md border-b border-outline-variant/60 flex items-center justify-between">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">edit</span> Edit Produk</h3>
        <button type="button" onclick="closeModal('editProdukModal<?= $p['id'] ?>')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
      </div>
      <form method="post" class="p-lg flex flex-col gap-4">
        <input type="hidden" name="action" value="edit_produk">
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <div>
          <label class="block text-xs font-semibold mb-1">Nama Produk *</label>
          <input type="text" name="nama" required maxlength="120" value="<?= htmlspecialchars($p['nama']) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Toko *</label>
          <select name="toko_id" required class="js-produk-toko w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white" data-target-kategori="editProdukKategori<?= $p['id'] ?>">
            <option value="">— Pilih toko —</option>
            <?php foreach ($tokoRows as $t): ?>
              <option value="<?= $t['id'] ?>" <?= (int) $p['toko_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Kategori</label>
          <select id="editProdukKategori<?= $p['id'] ?>" name="kategori_id" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
            <option value="">Tanpa kategori</option>
            <?php foreach ($kategoriRows as $k): ?>
              <option value="<?= $k['id'] ?>" data-toko-id="<?= (int) $k['toko_id'] ?>" class="<?= (int) $k['toko_id'] === (int) $p['toko_id'] ? '' : 'hidden' ?>" <?= (int) $k['toko_id'] === (int) $p['toko_id'] ? '' : 'hidden' ?> <?= (int) $p['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Harga Default (Rp) <span class="text-on-surface-variant font-normal">— maks. Rp <?= number_format(PRODUK_HARGA_MAX, 0, ',', '.') ?></span></label>
          <input type="number" name="harga_default" min="0" max="<?= PRODUK_HARGA_MAX ?>" value="<?= (int) $p['harga_default'] ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex items-center gap-3 pt-2">
          <button class="bg-primary text-on-primary rounded-lg px-6 py-2.5 font-semibold text-sm hover:opacity-90 flex items-center gap-2">
            <span class="material-symbols-outlined !text-base">save</span> Simpan Perubahan
          </button>
          <button type="button" onclick="closeModal('editProdukModal<?= $p['id'] ?>')" class="px-6 py-2.5 rounded-lg border border-outline-variant text-sm font-semibold hover:bg-surface-container-low">Batal</button>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php endif; ?>

<script src="assets/js/core/modal.js"></script>
<script src="assets/js/core/data-table.js"></script>
<script src="assets/js/pages/kategori.js"></script>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

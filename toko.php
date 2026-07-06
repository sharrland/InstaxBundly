<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'Kelola Data Toko';
$activeMenu = 'toko';

require_login();
$pdo = get_db();

$message = null; $messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_toko') {
        if (!can('add')) {
            $message = 'Anda tidak memiliki izin untuk menambah toko.'; $messageType = 'error';
        } else {
        $nama = normalize_title(trim($_POST['nama'] ?? ''));
        $tipe = trim($_POST['tipe'] ?? 'Marketplace');
        if ($nama === '') {
            $message = 'Nama toko wajib diisi.'; $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO toko (nama, tipe) VALUES (?, ?)");
                $stmt->execute([$nama, $tipe]);
                log_activity("Toko baru ditambahkan: {$nama}", 'Manajemen Toko', 'Sukses');
                $message = "Toko \"{$nama}\" berhasil ditambahkan.";
            } catch (Throwable $e) {
                $message = 'Toko dengan nama tersebut sudah ada.'; $messageType = 'error';
            }
        }
        }
    }

    if ($action === 'edit_toko') {
        if (!can('edit')) {
            $message = 'Anda tidak memiliki izin untuk mengubah data toko.'; $messageType = 'error';
        } else {
        $id = (int) $_POST['id'];
        $namaBaru = normalize_title(trim($_POST['nama'] ?? ''));
        $tipe = trim($_POST['tipe'] ?? 'Marketplace');

        $stmt = $pdo->prepare("SELECT nama FROM toko WHERE id = ?");
        $stmt->execute([$id]);
        $namaLama = $stmt->fetchColumn();

        if ($namaLama && $namaBaru !== '') {
            try {
                $pdo->prepare("UPDATE toko SET nama = ?, tipe = ? WHERE id = ?")->execute([$namaBaru, $tipe, $id]);
                if ($namaBaru !== $namaLama) {
                    // Sinkronkan nama toko pada seluruh transaksi terkait
                    $pdo->prepare("UPDATE transaksi SET lokasi_toko = ? WHERE lokasi_toko = ?")->execute([$namaBaru, $namaLama]);
                }
                log_activity("Toko diperbarui: {$namaLama} -> {$namaBaru}", 'Manajemen Toko', 'Sukses');
                $message = 'Data toko berhasil diperbarui.';
            } catch (Throwable $e) {
                $message = 'Gagal menyimpan: nama toko tersebut mungkin sudah dipakai.'; $messageType = 'error';
            }
        } else {
            $message = 'Nama toko wajib diisi.'; $messageType = 'error';
        }
        }
    }

    if ($action === 'delete_toko') {
        if (!can('delete')) {
            $message = 'Anda tidak memiliki izin untuk menghapus toko.'; $messageType = 'error';
        } else {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare("SELECT nama FROM toko WHERE id = ?");
        $stmt->execute([$id]);
        $nama = $stmt->fetchColumn();
        $pdo->prepare("DELETE FROM toko WHERE id = ?")->execute([$id]);
        log_activity("Toko dihapus: {$nama}", 'Manajemen Toko', 'Sukses');
        $message = "Toko \"{$nama}\" beserta seluruh kategori dan produk miliknya dihapus dari master data (data transaksi historis tetap tersimpan).";
        }
    }
}

$tokoRows = get_toko_rows();
$tipeOptions = ['Marketplace', 'Official Store', 'Branch Office', 'Direct Sales'];

require __DIR__ . '/includes/layout_header.php';
?>

<div class="flex flex-col gap-lg">
  <!-- Form tambah (atas, full width) -->
  <?php if (can('add')): ?>
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">add_business</span> Tambah Toko</h3>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:items-end">
      <input type="hidden" name="action" value="add_toko">
      <div>
        <label class="block text-xs font-semibold mb-1">Nama Toko *</label>
        <input type="text" name="nama" required maxlength="80" placeholder="cth. TikTok Shop" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1">Tipe</label>
        <select name="tipe" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
          <?php foreach ($tipeOptions as $opt): ?><option><?= $opt ?></option><?php endforeach; ?>
        </select>
      </div>
      <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold text-sm hover:opacity-90">Tambah Toko</button>
    </form>
  </div>
  <?php endif; ?>

  <!-- Daftar toko (bawah, full width) -->
  <div class="bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
    <div class="px-lg py-md border-b border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
      <h3 class="font-bold">Daftar Toko <span class="text-xs font-normal text-on-surface-variant">(<?= count($tokoRows) ?>)</span></h3>
      <div class="relative w-full sm:w-64">
        <span class="material-symbols-outlined !text-base text-on-surface-variant absolute left-2.5 top-1/2 -translate-y-1/2">search</span>
        <input type="text" id="filterToko" placeholder="Filter toko..." class="w-full border border-outline-variant rounded-lg pl-8 pr-3 py-2 text-sm">
      </div>
    </div>
    <?php $showAksiToko = can('edit') || can('delete'); ?>
    <div class="overflow-x-auto pr-lg">
      <table class="w-full text-sm min-w-[560px]">
        <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
          <tr>
            <th class="text-left px-lg py-2 font-semibold">No</th>
            <th class="text-left px-lg py-2 font-semibold">Nama Toko</th>
            <th class="text-left px-lg py-2 font-semibold">Tipe Toko</th>
            <?php if ($showAksiToko): ?><th class="text-left px-lg py-2 font-semibold">Aksi</th><?php endif; ?>
          </tr>
        </thead>
        <tbody id="listToko">
          <?php if (empty($tokoRows)): ?>
            <tr><td colspan="<?= $showAksiToko ? 4 : 3 ?>" class="px-lg py-10 text-center text-on-surface-variant">Belum ada data toko. Tambahkan lewat form di atas.</td></tr>
          <?php endif; ?>
          <?php $no = 1; ?>
          <?php foreach ($tokoRows as $t): ?>
            <tr data-row data-filter-name="<?= htmlspecialchars(mb_strtolower($t['nama'])) ?>" class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
              <td class="px-lg py-3 text-on-surface-variant" data-no-cell><?= $no++ ?></td>
              <td class="px-lg py-3 font-semibold"><?= htmlspecialchars($t['nama']) ?></td>
              <td class="px-lg py-3 text-on-surface-variant"><?= htmlspecialchars($t['tipe']) ?></td>
              <?php if ($showAksiToko): ?>
              <td class="px-lg py-3">
                <div class="flex items-center gap-3">
                  <?php if (can('edit')): ?>
                    <button type="button" onclick="openModal('editTokoModal<?= $t['id'] ?>')" class="text-primary" title="Edit"><span class="material-symbols-outlined !text-base">edit</span></button>
                  <?php endif; ?>
                  <?php if (can('delete')): ?>
                    <form method="post" onsubmit="return confirm('Hapus toko <?= htmlspecialchars($t['nama']) ?>? Seluruh kategori dan produk milik toko ini juga akan ikut terhapus.');" class="inline">
                      <input type="hidden" name="action" value="delete_toko">
                      <input type="hidden" name="id" value="<?= $t['id'] ?>">
                      <button class="text-error" title="Hapus"><span class="material-symbols-outlined !text-base">delete</span></button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
          <tr data-empty-row class="hidden"><td colspan="<?= $showAksiToko ? 4 : 3 ?>" class="px-lg py-10 text-center text-on-surface-variant">Tidak ada toko yang cocok dengan filter.</td></tr>
        </tbody>
      </table>
    </div>
    <div class="px-lg py-md border-t border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
      <span id="tokoPageInfo" class="text-xs text-on-surface-variant"></span>
      <div id="tokoPager" class="flex items-center gap-1.5"></div>
    </div>
  </div>
</div>

<!-- ====== MODAL EDIT TOKO (satu per baris) ====== -->
<?php if (can('edit')): ?>
<?php foreach ($tokoRows as $t): ?>
  <div id="editTokoModal<?= $t['id'] ?>" class="modal-overlay hidden fixed inset-0 bg-black/50 z-50 items-center justify-center p-4" onclick="if(event.target===this) closeModal('editTokoModal<?= $t['id'] ?>')">
    <div class="bg-white rounded-xl w-full max-w-md shadow-xl" onclick="event.stopPropagation()">
      <div class="px-lg py-md border-b border-outline-variant/60 flex items-center justify-between">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">edit</span> Edit Toko</h3>
        <button type="button" onclick="closeModal('editTokoModal<?= $t['id'] ?>')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
      </div>
      <form method="post" class="p-lg flex flex-col gap-4">
        <input type="hidden" name="action" value="edit_toko">
        <input type="hidden" name="id" value="<?= $t['id'] ?>">
        <div>
          <label class="block text-xs font-semibold mb-1">Nama Toko *</label>
          <input type="text" name="nama" required maxlength="80" value="<?= htmlspecialchars($t['nama']) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Tipe</label>
          <select name="tipe" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
            <?php foreach ($tipeOptions as $opt): ?>
              <option <?= $t['tipe'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex items-center gap-3 pt-2">
          <button class="bg-primary text-on-primary rounded-lg px-6 py-2.5 font-semibold text-sm hover:opacity-90 flex items-center gap-2">
            <span class="material-symbols-outlined !text-base">save</span> Simpan Perubahan
          </button>
          <button type="button" onclick="closeModal('editTokoModal<?= $t['id'] ?>')" class="px-6 py-2.5 rounded-lg border border-outline-variant text-sm font-semibold hover:bg-surface-container-low">Batal</button>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php endif; ?>

<script src="assets/js/core/modal.js"></script>
<script src="assets/js/core/data-table.js"></script>
<script src="assets/js/pages/toko.js"></script>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

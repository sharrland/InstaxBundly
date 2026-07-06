<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'Manajemen Data Transaksi';
$activeMenu = 'input';

require_login();

$message = null; $messageType = 'success';

// --- Handle tambah transaksi ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    if (!can('add_transaksi')) {
        $message = 'Anda tidak memiliki izin untuk menambah data transaksi.'; $messageType = 'error';
    } else {
    $invoice = trim($_POST['invoice_no']) ?: generate_invoice_no();
    $produkId = (int) ($_POST['produk_id'] ?? 0);
    $qty = max(1, min(TRANSAKSI_QTY_MAX, (int) ($_POST['qty'] ?? 1)));
    $tanggal = trim($_POST['tanggal'] ?? date('n/j/Y'));
    $tokoId = (int) ($_POST['toko_id'] ?? 0);
    $harga = max(0, min(TRANSAKSI_HARGA_MAX, (int) ($_POST['harga_satuan'] ?? 0)));

    $pdo = get_db();

    $produkRow = null;
    if ($produkId > 0) {
        $stmt = $pdo->prepare("SELECT p.nama, k.nama AS kategori_nama FROM produk p LEFT JOIN kategori k ON p.kategori_id = k.id WHERE p.id = ?");
        $stmt->execute([$produkId]);
        $produkRow = $stmt->fetch();
    }

    $tokoRow = null;
    if ($tokoId > 0) {
        $stmt = $pdo->prepare("SELECT nama FROM toko WHERE id = ?");
        $stmt->execute([$tokoId]);
        $tokoRow = $stmt->fetch();
    }

    if (!$produkRow || !$tokoRow) {
        $message = 'Pilih produk dan toko yang valid. Jika belum ada, tambahkan dulu lewat menu Kategori & Produk / Toko.';
        $messageType = 'error';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO transaksi (invoice_no, tanggal, nama_produk, kategori, lokasi_toko, metode_bayar, harga_satuan, qty, diskon_idr, total_penjualan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)
        ");
        $stmt->execute([
            $invoice, $tanggal, $produkRow['nama'], $produkRow['kategori_nama'] ?: 'Lainnya',
            $tokoRow['nama'], 'Manual Input', $harga, $qty, $harga * $qty
        ]);
        log_activity("Input Data Manual: {$produkRow['nama']} ({$invoice})", $tokoRow['nama'], 'Sukses');
        $message = "Transaksi {$invoice} berhasil disimpan. Logika Apriori akan otomatis memakai data terbaru ini.";
        $messageType = 'success';
    }
    }
}

// --- Handle hapus transaksi ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!can('delete')) {
        $message = 'Anda tidak memiliki izin untuk menghapus data transaksi.'; $messageType = 'error';
    } else {
    $id = (int) $_POST['id'];
    $pdo = get_db();
    $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id = ?");
    $stmt->execute([$id]);
    log_activity("Hapus Transaksi ID #{$id}", 'Manual', 'Sukses');
    $message = "Transaksi #{$id} berhasil dihapus.";
    $messageType = 'success';
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = (int) get_setting('items_per_page', 8);
$total = count_transactions($search);
$totalPages = max(1, (int) ceil($total / $pageSize));
$page = min($page, $totalPages);
$transactions = get_recent_transactions($pageSize, ($page - 1) * $pageSize, $search);

$pdo = get_db();
$tokoRows = $pdo->query("SELECT id, nama FROM toko ORDER BY nama ASC")->fetchAll();
$produkGrouped = get_produk_grouped();
$nextInvoice = generate_invoice_no();

$hasMasterData = !empty($tokoRows) && !empty($produkGrouped);

require __DIR__ . '/includes/layout_header.php';
?>

<?php if (!$hasMasterData): ?>
  <div class="mb-lg px-lg py-3 rounded-lg text-sm font-semibold bg-tertiary-fixed text-tertiary flex items-center gap-2">
    <span class="material-symbols-outlined !text-base">warning</span>
    Master data Toko dan/atau Produk masih kosong. Tambahkan dulu lewat menu
    <a href="toko.php" class="underline font-bold">Toko</a> dan
    <a href="kategori.php" class="underline font-bold">Kategori &amp; Produk</a>
    sebelum input transaksi manual.
  </div>
<?php endif; ?>

<!-- ====== FORM INPUT (atas, full width) ====== -->
<div class="bg-white rounded-xl border border-outline-variant/60 p-lg mb-lg">
  <div class="flex gap-2 mb-md bg-surface-container-low rounded-lg p-1 max-w-md">
    <button type="button" id="tabManualBtn" onclick="switchTab('manual')" class="flex-1 py-2 rounded-lg text-sm font-semibold bg-white shadow-sm">Input Manual</button>
    <button type="button" id="tabImportBtn" onclick="switchTab('import')" class="flex-1 py-2 rounded-lg text-sm font-semibold text-on-surface-variant">Import File</button>
  </div>

  <!-- ====== TAB: INPUT MANUAL ====== -->
  <div id="tabManual">
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">edit_note</span> Form Input Transaksi</h3>
    <form method="post" class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <input type="hidden" name="action" value="add">

      <div>
        <label class="block text-xs font-semibold mb-1">Nomor Invoice</label>
        <input type="text" name="invoice_no" placeholder="<?= htmlspecialchars($nextInvoice) ?> (kosongkan = otomatis)" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>

      <div>
        <label class="block text-xs font-semibold mb-1">Tanggal</label>
        <input type="text" name="tanggal" placeholder="<?= date('n/j/Y') ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>

      <div>
        <label class="block text-xs font-semibold mb-1">Produk *</label>
        <select id="produkSelect" name="produk_id" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
          <option value="">— Pilih produk —</option>
          <?php foreach ($produkGrouped as $katNama => $items): ?>
            <optgroup label="<?= htmlspecialchars($katNama) ?>">
              <?php foreach ($items as $p): ?>
                <option value="<?= $p['id'] ?>" data-harga="<?= (int) $p['harga_default'] ?>" data-kategori="<?= htmlspecialchars($katNama) ?>" data-toko-id="<?= (int) $p['toko_id'] ?>">
                  <?= htmlspecialchars($p['nama']) ?><?= $p['toko_nama'] ? ' — ' . htmlspecialchars($p['toko_nama']) : '' ?>
                </option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
        <span id="kategoriBadge" class="hidden inline-block mt-1 text-xs font-semibold text-primary"></span>
        <p class="text-xs text-on-surface-variant mt-1">Produk belum ada di daftar? Tambahkan dulu lewat menu <a href="kategori.php" class="text-primary font-semibold hover:underline">Kategori &amp; Produk</a>.</p>
      </div>

      <div>
        <label class="block text-xs font-semibold mb-1">Lokasi / Kanal Toko *</label>
        <select id="tokoSelect" name="toko_id" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
          <option value="">— Pilih toko —</option>
          <?php foreach ($tokoRows as $t): ?>
            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama']) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="text-xs text-on-surface-variant mt-1">Toko belum ada di daftar? Tambahkan dulu lewat menu <a href="toko.php" class="text-primary font-semibold hover:underline">Toko</a>. Pilih toko untuk menyaring daftar produk di atas.</p>
      </div>

      <div>
        <label class="block text-xs font-semibold mb-1">Quantity</label>
        <input type="number" name="qty" min="1" max="<?= TRANSAKSI_QTY_MAX ?>" value="1" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1">Harga Satuan (Rp)</label>
        <input id="hargaInput" type="number" name="harga_satuan" min="0" max="<?= TRANSAKSI_HARGA_MAX ?>" value="0" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>

      <div class="md:col-span-2">
        <button <?= $hasMasterData ? '' : 'disabled' ?> class="bg-primary text-on-primary rounded-lg py-2.5 font-semibold text-sm hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed px-8">Simpan Transaksi</button>
      </div>
    </form>

    <div class="mt-lg bg-primary-fixed/30 rounded-xl p-md text-xs text-on-surface-variant flex gap-2">
      <span class="material-symbols-outlined text-primary !text-base">info</span>
      <p>Beberapa baris dengan <b>Nomor Invoice yang sama</b> akan dianggap satu keranjang/transaksi oleh algoritma Apriori — gunakan invoice yang sama saat menambahkan beberapa produk dalam satu transaksi.</p>
    </div>
  </div>

  <!-- ====== TAB: IMPORT FILE ====== -->
  <div id="tabImport" class="hidden">
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">upload_file</span> Import Dataset</h3>
    <form id="importForm" class="flex flex-col gap-4 w-[88%] mx-auto">
      <div id="dropZone" class="border-2 border-dashed border-outline-variant rounded-2xl p-14 flex flex-col items-center justify-center text-center cursor-pointer hover:border-primary transition-colors">
        <span class="material-symbols-outlined text-primary !text-5xl">cloud_upload</span>
        <p class="text-base font-semibold mt-3">Klik untuk pilih file atau drag &amp; drop</p>
        <p class="text-xs text-on-surface-variant mt-1">Format: .csv, .tsv, .xlsx &mdash; bisa memilih beberapa file sekaligus</p>

        <div id="fileListWrap" class="hidden flex-col gap-2 text-left w-full max-w-md mt-5"></div>

        <input type="file" id="fileInput" name="file" accept=".csv,.tsv,.xlsx" multiple class="hidden">
      </div>

      <button type="submit" id="btnImport" class="w-full bg-primary text-on-primary rounded-lg py-2.5 px-8 font-semibold text-sm hover:opacity-90 flex items-center justify-center gap-2">
        <span class="material-symbols-outlined !text-base">play_arrow</span> Mulai Import
      </button>

      <div id="importResult"></div>
    </form>

    <div class="mt-lg bg-primary-fixed/30 rounded-xl p-md text-xs text-on-surface-variant flex items-start gap-2 w-[88%] mx-auto">
      <span class="material-symbols-outlined text-primary !text-base">info</span>
      <p>Kolom yang dikenali otomatis (tidak case-sensitive): <b>InvoiceNo, Tanggal, Nama_Produk, Kategori, Lokasi_Toko, Metode_Bayar, Harga_Satuan, Qty, Diskon_IDR, Total_Penjualan</b>. Kolom <b>Nama_Produk</b> dan <b>Lokasi_Toko</b> wajib ada; sisanya opsional. Baris tanpa Invoice akan diberi nomor otomatis. Produk &amp; toko baru dari hasil import otomatis ditambahkan ke master data.</p>
    </div>
  </div>
</div>

<!-- ====== TABEL TRANSAKSI (bawah, full width) ====== -->
<div class="bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
  <div class="flex items-center justify-between px-lg py-md border-b border-outline-variant/60 flex-wrap gap-3">
    <h3 class="font-bold">Daftar Transaksi <span class="text-xs font-normal text-on-surface-variant">(<?= $total ?> baris)</span></h3>
    <form method="get" class="flex">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari invoice / produk..." class="border border-outline-variant rounded-l-lg px-3 py-2 text-sm w-56">
      <button class="px-3 py-2 bg-surface-container-high rounded-r-lg border border-l-0 border-outline-variant">
        <span class="material-symbols-outlined !text-base">search</span>
      </button>
    </form>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm min-w-[640px]">
      <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
        <tr>
          <th class="text-left px-lg py-2 font-semibold">Invoice</th>
          <th class="text-left px-lg py-2 font-semibold">Produk</th>
          <th class="text-left px-lg py-2 font-semibold">Qty</th>
          <th class="text-left px-lg py-2 font-semibold">Lokasi</th>
          <?php if (can('delete')): ?><th class="text-left px-lg py-2 font-semibold">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="<?= can('delete') ? 5 : 4 ?>" class="px-lg py-10 text-center text-on-surface-variant">Tidak ada data ditemukan.</td></tr>
        <?php endif; ?>
        <?php foreach ($transactions as $t): ?>
          <tr class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
            <td class="px-lg py-3 font-semibold text-primary">#<?= htmlspecialchars($t['invoice_no']) ?></td>
            <td class="px-lg py-3">
              <p class="font-medium"><?= htmlspecialchars($t['nama_produk']) ?></p>
              <p class="text-xs text-on-surface-variant"><?= htmlspecialchars($t['kategori'] ?: '-') ?></p>
            </td>
            <td class="px-lg py-3"><?= (int) $t['qty'] ?></td>
            <td class="px-lg py-3"><?= htmlspecialchars($t['lokasi_toko']) ?></td>
            <?php if (can('delete')): ?>
            <td class="px-lg py-3">
              <form method="post" onsubmit="return confirm('Hapus transaksi ini?');" class="inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button class="text-error"><span class="material-symbols-outlined !text-base">delete</span></button>
              </form>
            </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="flex items-center justify-between px-lg py-md border-t border-outline-variant/60 text-sm">
    <span class="text-on-surface-variant">Halaman <?= $page ?> dari <?= $totalPages ?></span>
    <div class="flex gap-2">
      <?php $qs = $search ? '&q=' . urlencode($search) : ''; ?>
      <a href="?page=<?= max(1, $page - 1) ?><?= $qs ?>" class="px-3 py-1 rounded-lg border border-outline-variant <?= $page <= 1 ? 'pointer-events-none opacity-40' : '' ?>">Previous</a>
      <a href="?page=<?= min($totalPages, $page + 1) ?><?= $qs ?>" class="px-3 py-1 rounded-lg border border-outline-variant <?= $page >= $totalPages ? 'pointer-events-none opacity-40' : '' ?>">Next</a>
    </div>
  </div>
</div>

<script src="assets/js/pages/input_data.js"></script>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

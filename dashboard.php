<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/Apriori.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'Ringkasan Performa Bundling';
$activeMenu = 'dashboard';

require_login();

$stats = get_dashboard_stats();
$distribusi = get_distribusi_transaksi_per_toko();
$activities = get_recent_activity(100);

// Total Aturan Asosiasi HARUS mengikuti nilai min. support/confidence yang
// sedang dikonfigurasi di Pengaturan (bukan angka tetap), supaya begitu
// admin mengubah threshold di sana, KPI ini ikut berubah tanpa perlu apa-apa
// lagi. count_total_rules() sendiri sudah aman menghasilkan 0 (bukan error)
// kapan pun kombinasi threshold tidak menghasilkan aturan sama sekali.
$minSupport = (float) get_setting('default_support', '0.1');
$minConfidence = (float) get_setting('default_confidence', '0.5');
$totalRules = count_total_rules($minSupport, $minConfidence);

$maxJumlah = 1;
foreach ($distribusi as $d) {
    $maxJumlah = max($maxJumlah, $d['jumlah']);
}

require __DIR__ . '/includes/layout_header.php';
?>

<!-- Stat cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-lg mb-lg">
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <div class="w-10 h-10 rounded-lg bg-primary-fixed flex items-center justify-center mb-3">
      <span class="material-symbols-outlined text-primary">receipt_long</span>
    </div>
    <p class="text-sm text-on-surface-variant">Total Transaksi</p>
    <p class="text-2xl font-extrabold"><?= number_format($stats['total_transaksi']) ?></p>
  </div>
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <div class="w-10 h-10 rounded-lg bg-tertiary-fixed flex items-center justify-center mb-3">
      <span class="material-symbols-outlined text-tertiary">photo_camera</span>
    </div>
    <p class="text-sm text-on-surface-variant">Total Produk</p>
    <p class="text-2xl font-extrabold"><?= number_format($stats['total_produk']) ?></p>
  </div>
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <div class="w-10 h-10 rounded-lg bg-secondary-container flex items-center justify-center mb-3">
      <span class="material-symbols-outlined text-secondary">link</span>
    </div>
    <p class="text-sm text-on-surface-variant">Total Aturan Asosiasi</p>
    <p class="text-2xl font-extrabold"><?= number_format($totalRules) ?></p>
  </div>
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <div class="w-10 h-10 rounded-lg bg-success-container flex items-center justify-center mb-3">
      <span class="material-symbols-outlined text-success">storefront</span>
    </div>
    <p class="text-sm text-on-surface-variant">Total Toko</p>
    <p class="text-2xl font-extrabold"><?= number_format($stats['total_toko']) ?></p>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-lg mb-lg">
  <!-- Bar chart distribusi -->
  <div class="lg:col-span-2 bg-white rounded-xl border border-outline-variant/60 p-lg">
    <h3 class="font-bold mb-md">Distribusi Transaksi per Toko</h3>
    <div class="flex items-end gap-md h-56 border-b border-outline-variant/60 pb-2">
      <?php foreach ($distribusi as $d): ?>
        <?php $h = max(6, round(($d['jumlah'] / $maxJumlah) * 100)); ?>
        <div class="flex-1 flex flex-col items-center justify-end h-full group">
          <span class="text-xs font-semibold text-on-surface-variant mb-1 opacity-0 group-hover:opacity-100 transition"><?= $d['jumlah'] ?></span>
          <div class="w-full bg-primary-container rounded-t-lg hover:bg-primary transition-colors chart-bar" data-bar-height="<?= $h ?>"></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="flex gap-md mt-2">
      <?php foreach ($distribusi as $d): ?>
        <div class="flex-1 text-center text-xs text-on-surface-variant truncate"><?= htmlspecialchars($d['lokasi_toko']) ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Ringkasan rules -->
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg flex flex-col items-center justify-center text-center">
    <h3 class="font-bold mb-md self-start">Aturan Asosiasi</h3>
    <div class="relative w-36 h-36 rounded-full border-[14px] border-primary-fixed flex items-center justify-center">
      <div class="absolute inset-0 rounded-full border-[14px] border-primary donut-half-mask"></div>
      <div>
        <p class="text-3xl font-extrabold"><?= $totalRules ?></p>
        <p class="text-[10px] uppercase text-on-surface-variant tracking-wide">Total Rules</p>
      </div>
    </div>
    <p class="text-xs text-on-surface-variant mt-md">Dihitung otomatis dengan Min. Support 0.1 &amp; Min. Confidence 0.5 (default), gabungan semua toko.</p>
    <a href="apriori.php" class="mt-3 text-primary text-sm font-semibold hover:underline">Lihat detail &rarr;</a>
  </div>
</div>

<!-- Aktivitas terbaru -->
<div class="bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
  <div class="flex items-center justify-between px-lg py-md border-b border-outline-variant/60">
    <h3 class="font-bold">Aktivitas Terbaru</h3>
  </div>
  <div class="overflow-x-auto pr-lg">
    <table class="w-full text-sm min-w-[640px]">
      <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
        <tr>
          <th class="text-left px-lg py-2 font-semibold">Kegiatan</th>
          <th class="text-left px-lg py-2 font-semibold">Sumber</th>
          <th class="text-left px-lg py-2 font-semibold">Waktu</th>
          <th class="text-left px-lg py-2 font-semibold">Status</th>
        </tr>
      </thead>
      <tbody id="listAktivitas">
        <?php if (empty($activities)): ?>
          <tr><td colspan="4" class="px-lg py-6 text-center text-on-surface-variant">Belum ada aktivitas.</td></tr>
        <?php endif; ?>
        <?php foreach ($activities as $a): ?>
          <tr data-row class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
            <td class="px-lg py-3 font-medium"><?= htmlspecialchars($a['kegiatan']) ?></td>
            <td class="px-lg py-3 text-on-surface-variant"><?= htmlspecialchars($a['sumber'] ?? '-') ?></td>
            <td class="px-lg py-3 text-on-surface-variant">
              <span class="js-time-ago" data-created-at="<?= utc_to_epoch_ms($a['created_at']) ?>"><?= time_ago($a['created_at']) ?></span>
            </td>
            <td class="px-lg py-3">
              <?php
                $status = $a['status'];
                $cls = $status === 'Sukses' ? 'bg-success-container text-success' : ($status === 'Gagal' ? 'bg-error-container text-error' : 'bg-secondary-container text-secondary');
              ?>
              <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $cls ?>"><?= htmlspecialchars($status) ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (!empty($activities)): ?>
    <div class="px-lg py-md border-t border-outline-variant/60 flex flex-wrap items-center justify-between gap-3">
      <span id="aktivitasPageInfo" class="text-xs text-on-surface-variant"></span>
      <div id="aktivitasPager" class="flex items-center gap-1.5"></div>
    </div>
  <?php endif; ?>
</div>

<script src="assets/js/pages/dashboard-styles.js"></script>
<script src="assets/js/core/data-table.js"></script>
<script src="assets/js/pages/dashboard.js"></script>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/Apriori.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'Analisis Bundling Produk';
$activeMenu = 'apriori';
$tokoList = get_all_toko();
$defaultSupport = (float) get_setting('default_support', '0.1');
$defaultConfidence = (float) get_setting('default_confidence', '0.5');

require __DIR__ . '/includes/layout_header.php';
?>

<!-- Form kontrol -->
<div class="bg-white rounded-xl border border-outline-variant/60 p-lg mb-lg">
  <div class="grid grid-cols-1 md:grid-cols-4 gap-lg items-end">
    <div>
      <label class="block text-sm font-semibold mb-1">Pilih Toko</label>
      <select id="filterToko" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-surface-container-low">
        <option value="all">Semua Toko</option>
        <?php foreach ($tokoList as $t): ?>
          <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block text-sm font-semibold mb-1">Min. Support: <span id="lblSupport" class="text-primary"><?= number_format($defaultSupport, 2) ?></span></label>
      <input id="rangeSupport" type="range" min="0.01" max="0.6" step="0.01" value="<?= $defaultSupport ?>" class="w-full accent-primary">
    </div>
    <div>
      <label class="block text-sm font-semibold mb-1">Min. Confidence: <span id="lblConfidence" class="text-primary"><?= number_format($defaultConfidence, 2) ?></span></label>
      <input id="rangeConfidence" type="range" min="0.1" max="1" step="0.01" value="<?= $defaultConfidence ?>" class="w-full accent-primary">
    </div>
    <div>
      <button id="btnRun" class="w-full px-4 py-2 rounded-lg bg-primary text-on-primary text-sm font-semibold flex items-center justify-center gap-2 hover:opacity-90">
        <span class="material-symbols-outlined !text-base">play_arrow</span> Jalankan Apriori
      </button>
    </div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-lg mb-lg">
  <!-- Tabel rules -->
  <div class="lg:col-span-2 bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
    <div class="flex items-center justify-between px-lg py-md border-b border-outline-variant/60">
      <h3 class="font-bold">Association Rules</h3>
      <span id="ruleCountLabel" class="text-sm text-on-surface-variant">Found 0 Rules</span>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-sm min-w-[640px]">
        <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
          <tr>
            <th class="text-left px-lg py-2 font-semibold">Antecedent</th>
            <th class="text-left px-lg py-2 font-semibold">Consequent</th>
            <th class="text-left px-lg py-2 font-semibold">Support</th>
            <th class="text-left px-lg py-2 font-semibold">Confidence</th>
            <th class="text-left px-lg py-2 font-semibold">Lift</th>
          </tr>
        </thead>
        <tbody id="rulesTableBody">
          <tr><td colspan="5" class="px-lg py-10 text-center text-on-surface-variant">Klik "Jalankan Apriori" untuk melihat hasil.</td></tr>
        </tbody>
      </table>
    </div>
    <div id="pagination" class="flex items-center justify-between px-lg py-md border-t border-outline-variant/60 text-sm"></div>
  </div>

  <!-- Top bundling by lift -->
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <h3 class="font-bold mb-md">Top Bundling by Lift</h3>
    <div id="topLiftList" class="flex flex-col gap-4">
      <p class="text-on-surface-variant text-sm">Belum ada data.</p>
    </div>
  </div>
</div>

<!-- Insight ringkas -->
<div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
  <h3 class="font-bold mb-md">Ringkasan Frequent Itemsets</h3>
  <div id="itemsetSummary" class="text-sm text-on-surface-variant">Belum dijalankan.</div>
</div>

<script src="assets/js/pages/apriori.js"></script>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

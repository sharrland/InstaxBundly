/* assets/js/pages/apriori.js
 * Logika halaman Apriori Analysis: slider, AJAX run, render tabel & top-lift.
 */
document.addEventListener('DOMContentLoaded', function () {
  const elSupport = document.getElementById('rangeSupport');
  const elConfidence = document.getElementById('rangeConfidence');
  const elLblSupport = document.getElementById('lblSupport');
  const elLblConfidence = document.getElementById('lblConfidence');
  const elToko = document.getElementById('filterToko');
  const elBtnRun = document.getElementById('btnRun');
  const elBody = document.getElementById('rulesTableBody');
  const elRuleCount = document.getElementById('ruleCountLabel');
  const elTopLift = document.getElementById('topLiftList');
  const elSummary = document.getElementById('itemsetSummary');
  const elPagination = document.getElementById('pagination');

  let allRules = [];
  let currentPage = 1;
  const pageSize = 8;

  elSupport.addEventListener('input', () => elLblSupport.textContent = parseFloat(elSupport.value).toFixed(2));
  elConfidence.addEventListener('input', () => elLblConfidence.textContent = parseFloat(elConfidence.value).toFixed(2));

  function badgeConfidence(v) {
    if (v >= 0.7) return `<span class="px-2 py-1 rounded-full text-xs font-semibold bg-tertiary-fixed text-tertiary">${v.toFixed(2)} (High)</span>`;
    if (v >= 0.4) return `<span class="px-2 py-1 rounded-full text-xs font-semibold bg-secondary-container text-secondary">${v.toFixed(2)} (Medium)</span>`;
    return `<span class="px-2 py-1 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface-variant">${v.toFixed(2)} (Low)</span>`;
  }

  function badgeLift(v) {
    if (v > 1) return `<span class="px-2 py-1 rounded-full text-xs font-semibold bg-success-container text-success">${v.toFixed(2)} (Positive)</span>`;
    if (v === 1) return `<span class="px-2 py-1 rounded-full text-xs font-semibold bg-secondary-container text-secondary">${v.toFixed(2)} (Neutral)</span>`;
    return `<span class="px-2 py-1 rounded-full text-xs font-semibold bg-error-container text-error">${v.toFixed(2)} (Negative)</span>`;
  }

  function renderPage() {
    const start = (currentPage - 1) * pageSize;
    const pageRows = allRules.slice(start, start + pageSize);

    if (pageRows.length === 0) {
      elBody.innerHTML = `<tr><td colspan="5" class="px-lg py-10 text-center text-on-surface-variant">Tidak ada rule yang memenuhi kombinasi parameter ini. Coba turunkan Min. Support / Min. Confidence.</td></tr>`;
    } else {
      elBody.innerHTML = pageRows.map(r => `
        <tr class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
          <td class="px-lg py-3 font-medium">${r.antecedent.join(', ')}</td>
          <td class="px-lg py-3 font-medium">${r.consequent.join(', ')}</td>
          <td class="px-lg py-3">${r.support.toFixed(2)}</td>
          <td class="px-lg py-3">${badgeConfidence(r.confidence)}</td>
          <td class="px-lg py-3">${badgeLift(r.lift)}</td>
        </tr>
      `).join('');
    }

    const totalPages = Math.max(1, Math.ceil(allRules.length / pageSize));
    elPagination.innerHTML = `
      <span class="text-on-surface-variant">Menampilkan ${pageRows.length ? start + 1 : 0}-${start + pageRows.length} dari ${allRules.length}</span>
      <div class="flex items-center gap-2">
        <button ${currentPage <= 1 ? 'disabled' : ''} id="btnPrevPage" class="px-3 py-1 rounded-lg border border-outline-variant disabled:opacity-40">Previous</button>
        <span class="px-2">${currentPage} / ${totalPages}</span>
        <button ${currentPage >= totalPages ? 'disabled' : ''} id="btnNextPage" class="px-3 py-1 rounded-lg border border-outline-variant disabled:opacity-40">Next</button>
      </div>
    `;

    const prevBtn = document.getElementById('btnPrevPage');
    const nextBtn = document.getElementById('btnNextPage');
    if (prevBtn) prevBtn.addEventListener('click', () => changePage(-1));
    if (nextBtn) nextBtn.addEventListener('click', () => changePage(1));
  }

  function changePage(delta) {
    currentPage += delta;
    renderPage();
  }

  function renderTopLift() {
    const top = [...allRules].sort((a, b) => b.lift - a.lift).slice(0, 5);
    if (top.length === 0) {
      elTopLift.innerHTML = `<p class="text-on-surface-variant text-sm">Belum ada data.</p>`;
      return;
    }
    const maxLift = Math.max(...top.map(r => r.lift), 1);
    elTopLift.innerHTML = top.map(r => `
      <div>
        <div class="flex justify-between text-xs font-semibold mb-1">
          <span class="truncate">${r.antecedent.join('+')} &rarr; ${r.consequent.join('+')}</span>
          <span class="text-primary">${r.lift.toFixed(2)}</span>
        </div>
        <div class="w-full h-2 rounded-full bg-surface-container-high overflow-hidden">
          <div class="h-2 bg-primary rounded-full" style="width:${Math.min(100, (r.lift / maxLift) * 100)}%"></div>
        </div>
      </div>
    `).join('');
  }

  async function runApriori() {
    elBtnRun.disabled = true;
    elBtnRun.innerHTML = `<span class="material-symbols-outlined !text-base animate-spin">progress_activity</span> Memproses...`;
    elBody.innerHTML = `<tr><td colspan="5" class="px-lg py-10 text-center text-on-surface-variant">Menjalankan algoritma apriori...</td></tr>`;

    try {
      const params = new URLSearchParams({
        toko: elToko.value,
        min_support: elSupport.value,
        min_confidence: elConfidence.value
      });
      const res = await fetch('api/run_apriori.php?' + params.toString());
      const data = await res.json();

      if (!data.ok) {
        elBody.innerHTML = `<tr><td colspan="5" class="px-lg py-10 text-center text-error">${data.message || 'Terjadi kesalahan.'}</td></tr>`;
        return;
      }

      allRules = data.rules;
      currentPage = 1;
      elRuleCount.textContent = `Found ${allRules.length} Rules`;
      renderPage();
      renderTopLift();
      elSummary.innerHTML = `
        Total transaksi dianalisis: <b>${data.total_transaksi}</b> &middot;
        Frequent itemsets ditemukan: <b>${data.total_itemsets}</b> &middot;
        Toko: <b>${elToko.options[elToko.selectedIndex].text}</b> &middot;
        Parameter: Min. Support = <b>${parseFloat(elSupport.value).toFixed(2)}</b>, Min. Confidence = <b>${parseFloat(elConfidence.value).toFixed(2)}</b>
      `;
    } catch (e) {
      elBody.innerHTML = `<tr><td colspan="5" class="px-lg py-10 text-center text-error">Gagal memuat data: ${e}</td></tr>`;
    } finally {
      elBtnRun.disabled = false;
      elBtnRun.innerHTML = `<span class="material-symbols-outlined !text-base">play_arrow</span> Jalankan Apriori`;
    }
  }

  elBtnRun.addEventListener('click', runApriori);

  // Jalankan otomatis sekali saat halaman dibuka dengan parameter default
  runApriori();
});

/* assets/js/core/modal.js
 * Modal pop-up (overlay dialog) generik, dipakai di semua halaman yang
 * punya form edit dalam modal (mis. Toko, Kategori, Produk).
 *
 * Markup yang diharapkan:
 *   <div id="xxxModal" class="modal-overlay hidden fixed inset-0 bg-black/50 z-50 items-center justify-center p-4">
 *     ...
 *   </div>
 *
 * Pemakaian:
 *   openModal('xxxModal')
 *   closeModal('xxxModal')
 */
function openModal(id) {
  var modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.body.classList.add('overflow-hidden');
}

function closeModal(id) {
  var modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  document.body.classList.remove('overflow-hidden');
}

// Tutup modal yang sedang terbuka saat tombol Escape ditekan.
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay:not(.hidden)').forEach(function (m) {
      m.classList.add('hidden');
      m.classList.remove('flex');
    });
    document.body.classList.remove('overflow-hidden');
  }
});

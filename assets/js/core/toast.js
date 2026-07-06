/* assets/js/core/toast.js
 * Sistem popup notifikasi (toast) global, dipakai di seluruh halaman.
 * Panggil showToast(message, type) dari mana saja setelah DOM siap.
 * type: 'success' | 'error' | 'info'
 */
(function () {
  function ensureContainer() {
    var el = document.getElementById('toastContainer');
    if (!el) {
      el = document.createElement('div');
      el.id = 'toastContainer';
      el.className = 'fixed top-4 right-4 z-50 flex flex-col gap-2 w-full max-w-sm pointer-events-none';
      document.body.appendChild(el);
    }
    return el;
  }

  window.showToast = function (message, type) {
    if (!message) return;
    type = type || 'success';

    var palette = {
      success: { bg: 'bg-success-container', text: 'text-success', icon: 'check_circle' },
      error: { bg: 'bg-error-container', text: 'text-error', icon: 'error' },
      info: { bg: 'bg-primary-container', text: 'text-primary', icon: 'info' }
    };
    var p = palette[type] || palette.info;

    var container = ensureContainer();

    var toast = document.createElement('div');
    toast.className = p.bg + ' ' + p.text + ' rounded-xl shadow-lg px-4 py-3 flex items-start gap-2 text-sm font-semibold pointer-events-auto opacity-0 translate-x-4 transition-all duration-300';
    toast.innerHTML =
      '<span class="material-symbols-outlined !text-xl shrink-0">' + p.icon + '</span>' +
      '<span class="flex-1">' + message + '</span>' +
      '<button type="button" class="shrink-0 opacity-70 hover:opacity-100" aria-label="Tutup">' +
      '<span class="material-symbols-outlined !text-base">close</span></button>';

    container.appendChild(toast);

    // animate in
    requestAnimationFrame(function () {
      toast.classList.remove('opacity-0', 'translate-x-4');
    });

    function dismiss() {
      toast.classList.add('opacity-0', 'translate-x-4');
      setTimeout(function () { toast.remove(); }, 300);
    }

    toast.querySelector('button').addEventListener('click', dismiss);
    setTimeout(dismiss, 4000);
  };

  // Auto-trigger toast dari flash message PHP, dibaca lewat atribut
  // data-flash-message / data-flash-type pada <body> (lihat layout_header.php).
  // Dengan ini, halaman PHP tidak perlu lagi menulis <script> inline apa pun
  // untuk menampilkan notifikasi hasil submit form.
  document.addEventListener('DOMContentLoaded', function () {
    var msg = document.body.getAttribute('data-flash-message');
    if (msg) {
      window.showToast(msg, document.body.getAttribute('data-flash-type') || 'success');
    }
  });
})();

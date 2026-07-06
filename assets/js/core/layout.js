/* assets/js/core/layout.js
 * Logika dropdown profil pada header, dipakai di semua halaman.
 */
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('profileBtn');
  var dd = document.getElementById('profileDropdown');
  if (!btn || !dd) return;

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    dd.classList.toggle('hidden');
  });

  document.addEventListener('click', function () {
    dd.classList.add('hidden');
  });

  dd.addEventListener('click', function (e) {
    e.stopPropagation();
  });
});

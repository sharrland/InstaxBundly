/* assets/js/core/dynamic-style.js
 * Sebelumnya beberapa elemen (avatar berwarna, tinggi bar chart) memakai
 * atribut style="--variabel: nilai" langsung di file .php supaya nilai
 * dinamis dari database bisa dipakai bareng CSS custom property.
 *
 * Supaya file .php benar-benar bersih dari CSS/style apa pun, nilainya
 * sekarang dititipkan lewat atribut data-* biasa, dan skrip inilah yang
 * menerjemahkannya jadi CSS custom property saat halaman dimuat. Aturan
 * tampilannya sendiri tetap 100% ada di file CSS (core/base.css,
 * pages/dashboard.css) — di sini cuma "menyambungkan" nilai dinamisnya.
 *
 * Dipuat di akhir <body> (lewat layout_footer.php) supaya elemen targetnya
 * sudah ada di DOM saat skrip ini jalan — tidak perlu menunggu event apa
 * pun, jadi tidak ada efek "kedip" (nilai default muncul dulu baru berubah).
 */
document.querySelectorAll('[data-avatar-color]').forEach(function (el) {
  el.style.setProperty('--avatar-color', el.getAttribute('data-avatar-color'));
});

document.querySelectorAll('[data-bar-height]').forEach(function (el) {
  el.style.setProperty('--bar-height', el.getAttribute('data-bar-height') + '%');
});

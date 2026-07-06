<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Profil Saya';
$activeMenu = 'profile';

require_login();
$pdo = get_db();
$user = current_user();

$message = null; $messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $color = trim($_POST['avatar_color'] ?? '#0061a4');

        if ($name === '') {
            $message = 'Nama tidak boleh kosong.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, avatar_color = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$name, $email, $color, $user['id']]);
            log_activity("Profil diperbarui ({$user['username']})", 'Profile', 'Sukses');
            $message = 'Profil berhasil diperbarui.';
            $user = current_user(true); // paksa refresh cache statis supaya konsisten di seluruh halaman
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $message = 'Password lama tidak sesuai.';
            $messageType = 'error';
        } elseif (strlen($new) < 6) {
            $message = 'Password baru minimal 6 karakter.';
            $messageType = 'error';
        } elseif ($new !== $confirm) {
            $message = 'Konfirmasi password baru tidak cocok.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            log_activity("Password diubah ({$user['username']})", 'Profile', 'Sukses');
            $message = 'Password berhasil diubah.';
        }
    }
}

require __DIR__ . '/includes/layout_header.php';
?>

<div class="mb-lg">
  <h1 class="text-2xl font-extrabold">Profil Saya</h1>
  <p class="text-on-surface-variant text-sm mt-1">Kelola informasi akun dan keamanan login Anda.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-lg">
  <!-- Kartu identitas -->
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg text-center">
    <div class="w-20 h-20 rounded-full mx-auto flex items-center justify-center text-white text-2xl font-bold mb-4 avatar-circle" data-avatar-color="<?= htmlspecialchars($user['avatar_color']) ?>">
      <?= htmlspecialchars(user_initials($user['name'])) ?>
    </div>
    <p class="font-bold"><?= htmlspecialchars($user['name']) ?></p>
    <p class="text-xs text-on-surface-variant">@<?= htmlspecialchars($user['username']) ?></p>
    <span class="inline-block mt-3 px-3 py-1 rounded-full bg-primary-fixed text-primary text-xs font-semibold"><?= htmlspecialchars($user['role']) ?></span>
    <div class="mt-5 pt-5 border-t border-outline-variant/60 text-left text-xs text-on-surface-variant space-y-2">
      <p><span class="font-semibold text-on-surface">Email:</span> <?= htmlspecialchars($user['email'] ?: '-') ?></p>
      <p><span class="font-semibold text-on-surface">Bergabung:</span> <?= date('d M Y', strtotime($user['created_at'])) ?></p>
      <p><span class="font-semibold text-on-surface">Update terakhir:</span> <?= date('d M Y H:i', strtotime($user['updated_at'])) ?></p>
    </div>
  </div>

  <!-- Form edit profil -->
  <div class="lg:col-span-2 flex flex-col gap-lg">
    <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
      <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">badge</span> Informasi Akun</h3>
      <form method="post" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <input type="hidden" name="action" value="update_profile">
        <div class="sm:col-span-1">
          <label class="block text-xs font-semibold mb-1">Nama Lengkap</label>
          <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="sm:col-span-1">
          <label class="block text-xs font-semibold mb-1">Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="sm:col-span-1">
          <label class="block text-xs font-semibold mb-1">Username</label>
          <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-surface-container-low text-on-surface-variant">
        </div>
        <div class="sm:col-span-1">
          <label class="block text-xs font-semibold mb-1">Warna Avatar</label>
          <input type="color" name="avatar_color" value="<?= htmlspecialchars($user['avatar_color']) ?>" class="w-full h-10 border border-outline-variant rounded-lg px-1 py-1">
        </div>
        <div class="sm:col-span-2">
          <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold text-sm hover:opacity-90">Simpan Perubahan</button>
        </div>
      </form>
    </div>

    <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
      <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">lock</span> Ubah Password</h3>
      <form method="post" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <input type="hidden" name="action" value="change_password">
        <div>
          <label class="block text-xs font-semibold mb-1">Password Lama</label>
          <input type="password" name="current_password" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Password Baru</label>
          <input type="password" name="new_password" required minlength="6" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Konfirmasi Password Baru</label>
          <input type="password" name="confirm_password" required minlength="6" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="sm:col-span-3">
          <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold text-sm hover:opacity-90">Update Password</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

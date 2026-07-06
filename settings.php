<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Kelola Pengaturan';
$activeMenu = 'settings';

require_login();
$pdo = get_db();
$currentUser = current_user();

if (!can('manage_settings')) {
    require __DIR__ . '/includes/layout_header.php';
    ?>
    <div class="bg-white rounded-xl border border-outline-variant/60 p-xl text-center max-w-lg mx-auto mt-xl">
      <span class="material-symbols-outlined text-error !text-5xl mb-3 block">lock</span>
      <h2 class="font-bold text-lg mb-1">Akses Ditolak</h2>
      <p class="text-sm text-on-surface-variant">Halaman Pengaturan hanya bisa diakses oleh role Admin. Hubungi administrator jika Anda memerlukan perubahan konfigurasi atau manajemen pengguna.</p>
    </div>
    <?php
    require __DIR__ . '/includes/layout_footer.php';
    exit;
}

$message = null; $messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_general') {
        set_setting('app_name', trim($_POST['app_name'] ?: 'InstaxBundly'));
        set_setting('default_support', (string) max(0.01, min(1, (float) $_POST['default_support'])));
        set_setting('default_confidence', (string) max(0.01, min(1, (float) $_POST['default_confidence'])));
        set_setting('items_per_page', (string) max(5, (int) $_POST['items_per_page']));
        set_setting('currency', trim($_POST['currency'] ?: 'IDR'));
        log_activity('Pengaturan umum diperbarui', 'Settings', 'Sukses');
        $message = 'Pengaturan umum berhasil disimpan.';
    }

    if ($action === 'add_user') {
        $username = trim($_POST['username'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = trim($_POST['role'] ?? 'Staff');

        if ($username === '' || $name === '' || strlen($password) < 6) {
            $message = 'Lengkapi username, nama, dan password (min. 6 karakter).';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, name, email, password_hash, role, avatar_color) VALUES (?, ?, ?, ?, ?, ?)");
                $colors = ['#0061a4', '#db7900', '#1c8a4b', '#7c4dff', '#c2185b'];
                $stmt->execute([$username, $name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $colors[array_rand($colors)]]);
                log_activity("Pengguna baru ditambahkan: {$username}", 'User Management', 'Sukses');
                $message = "Pengguna {$username} berhasil ditambahkan.";
            } catch (Throwable $e) {
                $message = 'Gagal menambah pengguna: username mungkin sudah dipakai.';
                $messageType = 'error';
            }
        }
    }

    if ($action === 'delete_user') {
        $id = (int) $_POST['id'];
        if ($id === (int) $currentUser['id']) {
            $message = 'Anda tidak bisa menghapus akun yang sedang digunakan.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            log_activity("Pengguna dihapus (ID #{$id})", 'User Management', 'Sukses');
            $message = 'Pengguna berhasil dihapus.';
        }
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();

require __DIR__ . '/includes/layout_header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-lg mb-lg">
  <!-- Pengaturan umum -->
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">tune</span> Pengaturan Umum</h3>
    <form method="post" class="flex flex-col gap-4">
      <input type="hidden" name="action" value="save_general">
      <div>
        <label class="block text-xs font-semibold mb-1">Nama Aplikasi</label>
        <input type="text" name="app_name" value="<?= htmlspecialchars(get_setting('app_name', 'InstaxBundly')) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold mb-1">Default Min. Support</label>
          <input type="number" step="0.01" min="0.01" max="1" name="default_support" value="<?= htmlspecialchars(get_setting('default_support', '0.1')) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Default Min. Confidence</label>
          <input type="number" step="0.01" min="0.01" max="1" name="default_confidence" value="<?= htmlspecialchars(get_setting('default_confidence', '0.5')) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold mb-1">Item per Halaman</label>
          <input type="number" min="5" name="items_per_page" value="<?= htmlspecialchars(get_setting('items_per_page', '10')) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Mata Uang</label>
          <input type="text" name="currency" value="<?= htmlspecialchars(get_setting('currency', 'IDR')) ?>" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
      </div>
      <button class="bg-primary text-on-primary rounded-lg py-2.5 font-semibold text-sm hover:opacity-90 self-start px-5">Simpan Pengaturan</button>
    </form>
  </div>

  <!-- Tambah pengguna -->
  <div class="bg-white rounded-xl border border-outline-variant/60 p-lg">
    <h3 class="font-bold mb-md flex items-center gap-2"><span class="material-symbols-outlined text-primary">person_add</span> Tambah Pengguna</h3>
    <form method="post" class="flex flex-col gap-4">
      <input type="hidden" name="action" value="add_user">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold mb-1">Username *</label>
          <input type="text" name="username" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Nama Lengkap *</label>
          <input type="text" name="name" required class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold mb-1">Email</label>
          <input type="email" name="email" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Role</label>
          <select name="role" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm bg-white">
            <option value="Admin">Admin</option>
            <option value="Staff" selected>Staff</option>
            <option value="Viewer">Viewer</option>
          </select>
        </div>
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1">Password Awal *</label>
        <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full border border-outline-variant rounded-lg px-3 py-2 text-sm">
      </div>
      <button class="bg-primary text-on-primary rounded-lg py-2.5 font-semibold text-sm hover:opacity-90 self-start px-5">Tambah Pengguna</button>
    </form>
  </div>
</div>

<!-- Daftar pengguna -->
<div class="bg-white rounded-xl border border-outline-variant/60 overflow-hidden">
  <div class="px-lg py-md border-b border-outline-variant/60">
    <h3 class="font-bold">Manajemen Pengguna <span class="text-xs font-normal text-on-surface-variant">(<?= count($users) ?> akun)</span></h3>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm min-w-[560px]">
      <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase">
        <tr>
          <th class="text-left px-lg py-2 font-semibold">Pengguna</th>
          <th class="text-left px-lg py-2 font-semibold">Role</th>
          <th class="text-left px-lg py-2 font-semibold">Bergabung</th>
          <th class="text-left px-lg py-2 font-semibold">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr class="border-t border-outline-variant/40 hover:bg-surface-container-low/60">
            <td class="px-lg py-3 flex items-center gap-3">
              <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold avatar-circle" data-avatar-color="<?= htmlspecialchars($u['avatar_color']) ?>"><?= htmlspecialchars(user_initials($u['name'])) ?></div>
              <div>
                <p class="font-medium"><?= htmlspecialchars($u['name']) ?> <?php if ((int)$u['id'] === (int)$currentUser['id']): ?><span class="text-xs text-primary font-semibold">(Anda)</span><?php endif; ?></p>
                <p class="text-xs text-on-surface-variant">@<?= htmlspecialchars($u['username']) ?></p>
              </div>
            </td>
            <td class="px-lg py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold bg-secondary-container text-secondary"><?= htmlspecialchars($u['role']) ?></span></td>
            <td class="px-lg py-3 text-on-surface-variant"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td class="px-lg py-3">
              <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                <form method="post" onsubmit="return confirm('Hapus pengguna <?= htmlspecialchars($u['username']) ?>?');" class="inline">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="id" value="<?= $u['id'] ?>">
                  <button class="text-error"><span class="material-symbols-outlined !text-base">delete</span></button>
                </form>
              <?php else: ?>
                <span class="text-on-surface-variant text-xs">-</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>

<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$error = null;
$redirect = $_GET['redirect'] ?? 'dashboard.php';

if (is_logged_in()) {
    header('Location: ' . ($redirect ?: 'dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect = $_POST['redirect'] ?? 'dashboard.php';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (attempt_login($username, $password)) {
        log_activity("Login berhasil ({$username})", 'Auth', 'Sukses');
        header('Location: ' . ($redirect ?: 'dashboard.php'));
        exit;
    } else {
        $error = 'Username atau password salah.';
        log_activity("Percobaan login gagal ({$username})", 'Auth', 'Gagal');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Login | InstaxBundly</title>
<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script src="assets/js/core/base-styles.js"></script>
<script src="assets/js/pages/login.js"></script>
</head>
<body class="bg-background min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-sm">
    <div class="text-center mb-8">
      <h1 class="text-2xl font-extrabold text-primary">InstaxBundly</h1>
      <p class="text-on-surface-variant text-sm">Apriori Engine v1.0</p>
    </div>
    <div class="bg-white rounded-xl border border-outline-variant/60 p-8 shadow-sm">
      <h2 class="font-bold text-lg mb-1">Masuk ke akun</h2>
      <p class="text-xs text-on-surface-variant mb-6">Gunakan akun yang terdaftar oleh administrator.</p>

      <?php if ($error): ?>
        <div class="mb-4 px-4 py-2 rounded-lg bg-error-container text-error text-sm font-semibold"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" class="flex flex-col gap-4">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
        <div>
          <label class="block text-xs font-semibold mb-1">Username</label>
          <input type="text" name="username" required autofocus placeholder="admin" class="w-full border border-outline-variant rounded-lg px-3 py-2.5 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Password</label>
          <input type="password" name="password" required placeholder="••••••••" class="w-full border border-outline-variant rounded-lg px-3 py-2.5 text-sm">
        </div>
        <button class="bg-primary text-white rounded-lg py-2.5 font-semibold text-sm hover:opacity-90 flex items-center justify-center gap-2">
          <span class="material-symbols-outlined !text-base">login</span> Masuk
        </button>
      </form>
    </div>
  </div>
</body>
</html>

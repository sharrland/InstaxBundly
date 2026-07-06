<?php
require_once __DIR__ . '/auth.php';
require_login();

/**
 * layout_header.php
 * Dipakai di semua halaman. Variabel yang bisa di-set sebelum include:
 *   $pageTitle  (string)
 *   $activeMenu (string) salah satu: dashboard|toko|kategori|apriori|input|settings|profile
 */
$pageTitle = $pageTitle ?? 'InstaxBundly';
$activeMenu = $activeMenu ?? 'dashboard';

function nav_class(string $key, string $active): string
{
    if ($key === $active) {
        return 'flex items-center gap-3 px-md py-sm rounded-lg bg-primary-container/15 text-primary font-semibold border-l-4 border-primary -ml-1 pl-[12px]';
    }
    return 'flex items-center gap-3 px-md py-sm rounded-lg text-on-surface-variant hover:bg-surface-container-high transition-colors';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?= htmlspecialchars($pageTitle) ?> | <?= htmlspecialchars(get_setting('app_name', 'InstaxBundly')) ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script src="assets/js/core/tailwind-config.js"></script>
<script src="assets/js/core/base-styles.js"></script>
</head>
<body class="bg-background text-on-surface antialiased" data-items-per-page="<?= (int) get_setting('items_per_page', 10) ?>"<?php if (!empty($message)): ?> data-flash-message="<?= htmlspecialchars($message) ?>" data-flash-type="<?= htmlspecialchars($messageType ?? 'success') ?>"<?php endif; ?>>
<script src="assets/js/core/toast.js"></script>
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <aside class="w-sidebar-width shrink-0 bg-surface-container-low border-r border-outline-variant/60 flex flex-col justify-between py-lg px-md sticky top-0 h-screen">
    <div>
      <div class="mb-xl px-sm">
        <h1 class="text-lg font-extrabold text-on-surface leading-tight"><?= htmlspecialchars(get_setting('app_name', 'InstaxBundly')) ?></h1>
        <p class="text-xs text-on-surface-variant">Apriori Engine v1.0</p>
      </div>
      <nav class="flex flex-col gap-1">
        <a href="dashboard.php" class="<?= nav_class('dashboard', $activeMenu) ?>">
          <span class="material-symbols-outlined">grid_view</span>
          <span class="text-sm">Dashboard</span>
        </a>
        <a href="toko.php" class="<?= nav_class('toko', $activeMenu) ?>">
          <span class="material-symbols-outlined">storefront</span>
          <span class="text-sm">Toko</span>
        </a>
        <a href="kategori.php" class="<?= nav_class('kategori', $activeMenu) ?>">
          <span class="material-symbols-outlined">category</span>
          <span class="text-sm">Kategori &amp; Produk</span>
        </a>
        <a href="apriori.php" class="<?= nav_class('apriori', $activeMenu) ?>">
          <span class="material-symbols-outlined">bar_chart</span>
          <span class="text-sm">Apriori Analysis</span>
        </a>
        <a href="input_data.php" class="<?= nav_class('input', $activeMenu) ?>">
          <span class="material-symbols-outlined">note_add</span>
          <span class="text-sm">Input Data</span>
        </a>
      </nav>
    </div>
    <div class="flex flex-col gap-1 px-sm">
      <?php if (can('manage_settings')): ?>
      <a href="settings.php" class="<?= nav_class('settings', $activeMenu) ?>">
        <span class="material-symbols-outlined">settings</span> <span class="text-sm">Settings</span>
      </a>
      <?php endif; ?>
      <a href="logout.php" onclick="return confirm('Yakin ingin logout?');" class="flex items-center gap-3 px-md py-sm rounded-lg text-error hover:bg-error-container/40 text-sm">
        <span class="material-symbols-outlined">logout</span> Logout
      </a>
    </div>
  </aside>

  <!-- Main -->
  <div class="flex-1 flex flex-col min-w-0">
    <header class="h-16 shrink-0 border-b border-outline-variant/60 bg-surface/80 backdrop-blur flex items-center justify-between px-xl sticky top-0 z-10">
      <h2 class="text-xl font-bold text-primary"><?= htmlspecialchars($pageTitle) ?></h2>
      <div class="flex items-center gap-lg relative">
        <?php $__headerUser = current_user(); ?>
        <div class="relative">
          <button id="profileBtn" class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold avatar-circle" data-avatar-color="<?= htmlspecialchars($__headerUser['avatar_color'] ?? '#0061a4') ?>">
              <?= htmlspecialchars(user_initials($__headerUser['name'] ?? 'User')) ?>
            </div>
            <span class="text-sm font-semibold hidden sm:inline"><?= htmlspecialchars($__headerUser['name'] ?? '') ?></span>
            <span class="material-symbols-outlined !text-base text-on-surface-variant">expand_more</span>
          </button>
          <div id="profileDropdown" class="hidden absolute right-0 mt-3 w-56 bg-white border border-outline-variant/60 rounded-xl shadow-lg z-20 overflow-hidden">
            <div class="px-4 py-3 border-b border-outline-variant/60">
              <p class="font-semibold text-sm truncate"><?= htmlspecialchars($__headerUser['name'] ?? '') ?></p>
              <p class="text-xs text-on-surface-variant truncate"><?= htmlspecialchars($__headerUser['email'] ?? '') ?></p>
            </div>
            <a href="profile.php" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-surface-container-low"><span class="material-symbols-outlined !text-base">person</span> Profil Saya</a>
            <?php if (can('manage_settings')): ?>
            <a href="settings.php" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-surface-container-low"><span class="material-symbols-outlined !text-base">settings</span> Pengaturan</a>
            <?php endif; ?>
            <a href="logout.php" onclick="return confirm('Yakin ingin logout?');" class="flex items-center gap-2 px-4 py-2.5 text-sm text-error hover:bg-error-container/40"><span class="material-symbols-outlined !text-base">logout</span> Logout</a>
          </div>
        </div>
      </div>
    </header>
    <main class="flex-1 px-xl py-lg">

<?php
/**
 * auth.php
 * Helper autentikasi berbasis session PHP native.
 * Include file ini SETELAH config.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(bool $forceRefresh = false): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cache = null;
    if ($cache !== null && !$forceRefresh) {
        return $cache;
    }
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }
    $cache = $user;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Panggil di paling atas setiap halaman yang butuh login.
 * Jika belum login, redirect ke login.php dan simpan halaman tujuan.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        $target = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
        header('Location: login.php?redirect=' . urlencode($target));
        exit;
    }
}

function attempt_login(string $username, string $password): bool
{
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        return true;
    }
    return false;
}

function do_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $initials ?: 'U';
}

/**
 * Role user yang sedang login. Default 'Viewer' (paling terbatas) kalau
 * entah bagaimana belum login / datanya tidak lengkap, supaya gagalnya
 * selalu ke arah "kurang akses" bukan "kelebihan akses".
 */
function current_role(): string
{
    $user = current_user();
    return $user['role'] ?? 'Viewer';
}

/**
 * Matriks hak akses per role:
 * - Admin  : semua hak -- tambah, edit, hapus, lihat data, kelola pengguna & pengaturan.
 * - Staff  : lihat, tambah, dan edit data (toko/kategori/produk/transaksi).
 *            TIDAK bisa menghapus apa pun, dan tidak bisa membuka Pengaturan.
 * - Viewer : hanya bisa melihat data. Satu-satunya aksi "tulis" yang boleh
 *            dilakukan Viewer adalah menambahkan data transaksi lewat Input
 *            Data (baik input manual maupun import file) -- tidak bisa
 *            menambah/mengubah/menghapus master data (toko/kategori/produk),
 *            dan tidak bisa membuka Pengaturan.
 *
 * $action yang dikenal: 'view', 'add', 'edit', 'delete', 'add_transaksi',
 * 'manage_settings'.
 */
function can(string $action): bool
{
    $matrix = [
        'Admin'  => ['view', 'add', 'edit', 'delete', 'add_transaksi', 'manage_settings'],
        'Staff'  => ['view', 'add', 'edit', 'add_transaksi'],
        'Viewer' => ['view', 'add_transaksi'],
    ];
    $allowed = $matrix[current_role()] ?? ['view'];
    return in_array($action, $allowed, true);
}

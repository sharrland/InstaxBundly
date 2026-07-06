<?php
/**
 * data.php - helper query data dari database untuk dipakai di semua halaman
 */

function get_all_toko(): array
{
    $pdo = get_db();
    $stmt = $pdo->query("SELECT nama FROM toko ORDER BY nama ASC");
    return array_column($stmt->fetchAll(), 'nama');
}

function get_all_kategori(): array
{
    $pdo = get_db();
    $stmt = $pdo->query("SELECT nama FROM kategori ORDER BY nama ASC");
    return array_column($stmt->fetchAll(), 'nama');
}

function get_toko_rows(): array
{
    $pdo = get_db();
    return $pdo->query("
        SELECT t.*, (SELECT COUNT(DISTINCT invoice_no) FROM transaksi WHERE lokasi_toko = t.nama) AS jumlah_transaksi
        FROM toko t ORDER BY t.nama ASC
    ")->fetchAll();
}

function get_kategori_rows(): array
{
    $pdo = get_db();
    return $pdo->query("
        SELECT k.*, t.nama AS toko_nama,
               (SELECT COUNT(*) FROM produk WHERE kategori_id = k.id) AS jumlah_produk
        FROM kategori k
        LEFT JOIN toko t ON k.toko_id = t.id
        ORDER BY t.nama ASC, k.nama ASC
    ")->fetchAll();
}

function get_produk_rows(): array
{
    $pdo = get_db();
    return $pdo->query("
        SELECT p.*, k.nama AS kategori_nama, t.nama AS toko_nama
        FROM produk p
        LEFT JOIN kategori k ON p.kategori_id = k.id
        LEFT JOIN toko t ON p.toko_id = t.id
        ORDER BY t.nama ASC, k.nama ASC, p.nama ASC
    ")->fetchAll();
}

/**
 * Daftar produk dikelompokkan per kategori, dipakai untuk <select> bergrup
 * pada form input manual transaksi.
 */
function get_produk_grouped(): array
{
    $rows = get_produk_rows();
    $grouped = [];
    foreach ($rows as $r) {
        $kat = $r['kategori_nama'] ?: 'Lainnya';
        $grouped[$kat][] = $r;
    }
    return $grouped;
}

function get_dashboard_stats(): array
{
    $pdo = get_db();

    $totalTransaksi = (int) $pdo->query("SELECT COUNT(DISTINCT invoice_no) FROM transaksi")->fetchColumn();
    $totalProduk = (int) $pdo->query("SELECT COUNT(DISTINCT nama_produk) FROM transaksi")->fetchColumn();
    $totalToko = (int) $pdo->query("SELECT COUNT(DISTINCT lokasi_toko) FROM transaksi")->fetchColumn();

    return [
        'total_transaksi' => $totalTransaksi,
        'total_produk'    => $totalProduk,
        'total_toko'      => $totalToko,
    ];
}

function get_distribusi_transaksi_per_toko(): array
{
    $pdo = get_db();
    $stmt = $pdo->query("
        SELECT lokasi_toko, COUNT(DISTINCT invoice_no) AS jumlah
        FROM transaksi
        GROUP BY lokasi_toko
        ORDER BY jumlah DESC
    ");
    return $stmt->fetchAll();
}

function get_recent_activity(int $limit = 6): array
{
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM activity_log ORDER BY id DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Ambil baris transaksi (invoice_no, nama_produk) untuk dijadikan basket apriori.
 * $toko = null artinya semua toko digabung.
 */
function get_rows_for_basket(?string $toko = null): array
{
    $pdo = get_db();
    if ($toko && $toko !== 'all') {
        $stmt = $pdo->prepare("SELECT invoice_no, nama_produk FROM transaksi WHERE lokasi_toko = ?");
        $stmt->execute([$toko]);
    } else {
        $stmt = $pdo->query("SELECT invoice_no, nama_produk FROM transaksi");
    }
    return $stmt->fetchAll();
}

function get_recent_transactions(int $limit = 10, int $offset = 0, string $search = ''): array
{
    $pdo = get_db();
    if ($search !== '') {
        $stmt = $pdo->prepare("
            SELECT * FROM transaksi
            WHERE invoice_no LIKE ? OR nama_produk LIKE ?
            ORDER BY id DESC LIMIT ? OFFSET ?
        ");
        $like = "%{$search}%";
        $stmt->bindValue(1, $like);
        $stmt->bindValue(2, $like);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->bindValue(4, $offset, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM transaksi ORDER BY id DESC LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
    }
    return $stmt->fetchAll();
}

function count_transactions(string $search = ''): int
{
    $pdo = get_db();
    if ($search !== '') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE invoice_no LIKE ? OR nama_produk LIKE ?");
        $like = "%{$search}%";
        $stmt->execute([$like, $like]);
    } else {
        $stmt = $pdo->query("SELECT COUNT(*) FROM transaksi");
        return (int) $stmt->fetchColumn();
    }
    return (int) $stmt->fetchColumn();
}

function get_distinct_produk(): array
{
    $pdo = get_db();
    $stmt = $pdo->query("SELECT DISTINCT nama_produk FROM transaksi ORDER BY nama_produk ASC");
    return array_column($stmt->fetchAll(), 'nama_produk');
}

function generate_invoice_no(): string
{
    $pdo = get_db();
    $stmt = $pdo->query("SELECT invoice_no FROM transaksi WHERE invoice_no LIKE 'TR%' ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    $nextNumber = 1;
    if ($last && preg_match('/TR(\d+)/', $last, $m)) {
        $nextNumber = ((int) $m[1]) + 1;
    }
    return 'TR' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
}

function count_total_rules(float $minSupport = 0.1, float $minConfidence = 0.5): int
{
    $rows = get_rows_for_basket(null);
    $basket = Apriori::buildBasketFromRows($rows);
    $apriori = new Apriori($basket, $minSupport, $minConfidence);
    $result = $apriori->run();
    return count($result['rules']);
}

<?php
/**
 * config.php
 * Konfigurasi dasar aplikasi + koneksi database SQLite.
 * Menggunakan SQLite supaya aplikasi langsung jalan tanpa setup MySQL terpisah.
 * (Jika ingin pakai MySQL, cukup ganti blok PDO di bawah ini.)
 */

error_reporting(E_ALL & ~E_DEPRECATED);
date_default_timezone_set('Asia/Jakarta');

define('BASE_PATH', dirname(__DIR__));
define('DB_FILE', BASE_PATH . '/data/instax_bundler.sqlite');
define('CSV_SEED_FILE', BASE_PATH . '/data/instax_sales_transaction_2025.csv');

// Batasan maksimal angka untuk input form (mencegah nilai tidak wajar / overflow)
define('PRODUK_HARGA_MAX', 100000000);   // Rp 100.000.000 per unit
define('TRANSAKSI_QTY_MAX', 100000);     // 100.000 pcs per baris transaksi
define('TRANSAKSI_HARGA_MAX', 100000000); // Rp 100.000.000 per unit transaksi

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $isNew = !file_exists(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    if ($isNew) {
        init_schema($pdo);
        seed_from_csv($pdo);
    } else {
        // Pastikan tabel baru (users, toko, kategori, dst) tetap dibuat
        // walau database lama sudah ada dari versi sebelumnya.
        init_schema($pdo);
        migrate_master_data_toko($pdo);
    }
    init_seed_extras($pdo);

    return $pdo;
}

/**
 * Migrasi untuk database lama: dulu kategori & produk adalah master data
 * global (dipakai bersama semua toko), sekarang tiap kategori/produk WAJIB
 * terikat ke satu toko tertentu (toko_id). Fungsi ini menambahkan kolom
 * toko_id kalau belum ada, dengan cara membangun ulang tabel (rename ->
 * create baru -> copy data -> drop), karena SQLite tidak bisa menambah
 * constraint UNIQUE komposit lewat ALTER TABLE biasa.
 *
 * Baris lama ditebak toko-nya dari riwayat transaksi (toko dengan jumlah
 * kemunculan terbanyak untuk kategori/produk tsb). Kalau tidak ada riwayat
 * yang cocok, toko_id dibiarkan NULL ("Tanpa Toko") dan bisa diisi manual
 * lewat menu edit.
 */
function migrate_master_data_toko(PDO $pdo): void
{
    $hasColumn = function (PDO $pdo, string $table, string $column): bool {
        $cols = $pdo->query("PRAGMA table_info({$table})")->fetchAll();
        foreach ($cols as $c) {
            if ($c['name'] === $column) return true;
        }
        return false;
    };

    // --- Kategori ---
    if (!$hasColumn($pdo, 'kategori', 'toko_id')) {
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->exec("ALTER TABLE kategori RENAME TO kategori_migrate_old");
        $pdo->exec("
            CREATE TABLE kategori (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nama TEXT NOT NULL,
                toko_id INTEGER,
                keterangan TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (toko_id) REFERENCES toko(id) ON DELETE CASCADE,
                UNIQUE (toko_id, nama)
            )
        ");

        $guessStmt = $pdo->prepare("
            SELECT t.id FROM transaksi tr
            JOIN toko t ON t.nama = tr.lokasi_toko
            WHERE tr.kategori = ?
            GROUP BY t.id ORDER BY COUNT(*) DESC LIMIT 1
        ");
        $insertStmt = $pdo->prepare("INSERT INTO kategori (id, nama, toko_id, keterangan, created_at) VALUES (?, ?, ?, ?, ?)");

        $oldRows = $pdo->query("SELECT * FROM kategori_migrate_old")->fetchAll();
        foreach ($oldRows as $r) {
            $guessStmt->execute([$r['nama']]);
            $tokoId = $guessStmt->fetchColumn() ?: null;
            try {
                $insertStmt->execute([$r['id'], $r['nama'], $tokoId ?: null, $r['keterangan'], $r['created_at']]);
            } catch (Throwable $e) {
                // Nama sudah dipakai kategori lain di toko tebakan yang sama - lewati, biarkan tanpa toko.
                try {
                    $insertStmt->execute([$r['id'], $r['nama'], null, $r['keterangan'], $r['created_at']]);
                } catch (Throwable $e2) {
                    // lewati baris yang benar-benar tidak bisa dimigrasikan
                }
            }
        }
        $pdo->exec("DROP TABLE kategori_migrate_old");
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    // --- Produk ---
    if (!$hasColumn($pdo, 'produk', 'toko_id')) {
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->exec("ALTER TABLE produk RENAME TO produk_migrate_old");
        $pdo->exec("
            CREATE TABLE produk (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nama TEXT NOT NULL,
                kategori_id INTEGER,
                toko_id INTEGER,
                harga_default INTEGER DEFAULT 0,
                keterangan TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
                FOREIGN KEY (toko_id) REFERENCES toko(id) ON DELETE CASCADE,
                UNIQUE (toko_id, nama)
            )
        ");

        $guessStmt = $pdo->prepare("
            SELECT t.id FROM transaksi tr
            JOIN toko t ON t.nama = tr.lokasi_toko
            WHERE tr.nama_produk = ?
            GROUP BY t.id ORDER BY COUNT(*) DESC LIMIT 1
        ");
        $insertStmt = $pdo->prepare("INSERT INTO produk (id, nama, kategori_id, toko_id, harga_default, keterangan, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");

        $oldRows = $pdo->query("SELECT * FROM produk_migrate_old")->fetchAll();
        foreach ($oldRows as $r) {
            $guessStmt->execute([$r['nama']]);
            $tokoId = $guessStmt->fetchColumn() ?: null;
            try {
                $insertStmt->execute([$r['id'], $r['nama'], $r['kategori_id'], $tokoId ?: null, $r['harga_default'], $r['keterangan'], $r['created_at']]);
            } catch (Throwable $e) {
                try {
                    $insertStmt->execute([$r['id'], $r['nama'], $r['kategori_id'], null, $r['harga_default'], $r['keterangan'], $r['created_at']]);
                } catch (Throwable $e2) {
                    // lewati baris yang benar-benar tidak bisa dimigrasikan
                }
            }
        }
        $pdo->exec("DROP TABLE produk_migrate_old");
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
}

function init_schema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS transaksi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_no TEXT NOT NULL,
            tanggal TEXT,
            nama_produk TEXT NOT NULL,
            kategori TEXT,
            lokasi_toko TEXT NOT NULL,
            metode_bayar TEXT,
            harga_satuan INTEGER DEFAULT 0,
            qty INTEGER DEFAULT 1,
            diskon_idr INTEGER DEFAULT 0,
            total_penjualan INTEGER DEFAULT 0,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kegiatan TEXT NOT NULL,
            sumber TEXT,
            status TEXT DEFAULT 'Sukses',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            email TEXT,
            password_hash TEXT NOT NULL,
            role TEXT DEFAULT 'Admin',
            avatar_color TEXT DEFAULT '#0061a4',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS toko (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL UNIQUE,
            tipe TEXT DEFAULT 'Marketplace',
            keterangan TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS kategori (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            toko_id INTEGER,
            keterangan TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (toko_id) REFERENCES toko(id) ON DELETE CASCADE,
            UNIQUE (toko_id, nama)
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS produk (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            kategori_id INTEGER,
            toko_id INTEGER,
            harga_default INTEGER DEFAULT 0,
            keterangan TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
            FOREIGN KEY (toko_id) REFERENCES toko(id) ON DELETE CASCADE,
            UNIQUE (toko_id, nama)
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            skey TEXT PRIMARY KEY,
            svalue TEXT
        )
    ");

    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_invoice ON transaksi (invoice_no)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_toko ON transaksi (lokasi_toko)");
}

function init_seed_extras(PDO $pdo): void
{
    // Default admin user
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("INSERT INTO users (username, name, email, password_hash, role, avatar_color) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'Administrator', 'admin@instaxbundler.test', password_hash('admin123', PASSWORD_DEFAULT), 'Admin', '#0061a4']);
    }

    // Default settings
    $defaults = [
        'app_name'        => 'InstaxBundly',
        'default_support'    => '0.1',
        'default_confidence' => '0.5',
        'items_per_page'  => '10',
        'currency'        => 'IDR',
    ];
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO settings (skey, svalue) VALUES (?, ?)");
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    // Migrasi nama aplikasi lama (versi sebelum rebranding) ke "InstaxBundly".
    // Tidak menimpa kalau admin sudah sengaja mengganti nama aplikasinya sendiri.
    $pdo->exec("UPDATE settings SET svalue = 'InstaxBundly' WHERE skey = 'app_name' AND svalue IN ('Instax Insight', 'Instax Bundler')");

    // Sinkronisasi master toko & kategori dari data transaksi yang sudah ada
    $tokoCount = (int) $pdo->query("SELECT COUNT(*) FROM toko")->fetchColumn();
    if ($tokoCount === 0) {
        $rows = $pdo->query("SELECT DISTINCT lokasi_toko FROM transaksi WHERE lokasi_toko IS NOT NULL AND lokasi_toko != ''")->fetchAll();
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO toko (nama, tipe) VALUES (?, 'Marketplace')");
        foreach ($rows as $r) {
            $stmt->execute([$r['lokasi_toko']]);
        }
    }

    $katCount = (int) $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();
    if ($katCount === 0) {
        // Satu baris kategori per kombinasi (kategori, toko) -- tiap toko
        // punya katalog kategorinya sendiri-sendiri, bukan berbagi satu
        // daftar kategori global.
        $rows = $pdo->query("
            SELECT DISTINCT kategori, lokasi_toko
            FROM transaksi
            WHERE kategori IS NOT NULL AND kategori != ''
              AND lokasi_toko IS NOT NULL AND lokasi_toko != ''
        ")->fetchAll();
        $tokoIdStmt = $pdo->prepare("SELECT id FROM toko WHERE nama = ?");
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO kategori (nama, toko_id) VALUES (?, ?)");
        foreach ($rows as $r) {
            $tokoIdStmt->execute([$r['lokasi_toko']]);
            $tokoId = $tokoIdStmt->fetchColumn();
            if ($tokoId) {
                $stmt->execute([$r['kategori'], $tokoId]);
            }
        }
    }

    $produkCount = (int) $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
    if ($produkCount === 0) {
        // Satu baris produk per kombinasi (produk, toko) -- harga rata-rata
        // dihitung per toko juga, karena harga bisa berbeda antar toko.
        $rows = $pdo->query("
            SELECT nama_produk, kategori, lokasi_toko, AVG(harga_satuan) AS harga
            FROM transaksi
            WHERE nama_produk IS NOT NULL AND nama_produk != ''
              AND lokasi_toko IS NOT NULL AND lokasi_toko != ''
            GROUP BY nama_produk, lokasi_toko
        ")->fetchAll();

        $tokoIdStmt = $pdo->prepare("SELECT id FROM toko WHERE nama = ?");
        $katIdStmt = $pdo->prepare("SELECT id FROM kategori WHERE nama = ? AND toko_id = ?");
        $katInsertStmt = $pdo->prepare("INSERT OR IGNORE INTO kategori (nama, toko_id) VALUES (?, ?)");
        $produkStmt = $pdo->prepare("INSERT OR IGNORE INTO produk (nama, kategori_id, toko_id, harga_default) VALUES (?, ?, ?, ?)");

        foreach ($rows as $r) {
            $tokoIdStmt->execute([$r['lokasi_toko']]);
            $tokoId = $tokoIdStmt->fetchColumn();
            if (!$tokoId) {
                continue;
            }

            $katNama = trim((string) $r['kategori']) ?: 'Lainnya';
            $katIdStmt->execute([$katNama, $tokoId]);
            $katId = $katIdStmt->fetchColumn();
            if (!$katId) {
                $katInsertStmt->execute([$katNama, $tokoId]);
                $katId = (int) $pdo->lastInsertId();
            }
            $produkStmt->execute([$r['nama_produk'], $katId, $tokoId, (int) round((float) $r['harga'])]);
        }
    }
}

/**
 * Normalisasi nama toko supaya konsisten (samakan dengan langkah
 * preprocessing .str.strip().str.title() pada notebook Colab).
 */
function normalize_title(string $value): string
{
    $value = trim(preg_replace('/\s+/', ' ', $value));
    if (function_exists('mb_convert_case')) {
        return mb_convert_case(mb_strtolower($value), MB_CASE_TITLE, "UTF-8");
    }
    return ucwords(strtolower($value));
}

function seed_from_csv(PDO $pdo): void
{
    if (!file_exists(CSV_SEED_FILE)) {
        return;
    }

    $handle = fopen(CSV_SEED_FILE, 'r');
    if (!$handle) {
        return;
    }

    $header = fgetcsv($handle);
    $header = array_map('trim', $header);
    $idx = array_flip($header);

    $stmt = $pdo->prepare("
        INSERT INTO transaksi
            (invoice_no, tanggal, nama_produk, kategori, lokasi_toko, metode_bayar,
             harga_satuan, qty, diskon_idr, total_penjualan)
        VALUES (:invoice_no, :tanggal, :nama_produk, :kategori, :lokasi_toko, :metode_bayar,
                :harga_satuan, :qty, :diskon_idr, :total_penjualan)
    ");

    $pdo->beginTransaction();
    $count = 0;
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) < count($header)) {
            continue;
        }

        $qty = isset($idx['Qty']) ? $row[$idx['Qty']] : 1;
        $qty = ($qty === '' || $qty === null) ? 1 : (int) round((float) $qty);

        $stmt->execute([
            ':invoice_no'      => $row[$idx['InvoiceNo']] ?? '',
            ':tanggal'         => $row[$idx['Tanggal']] ?? '',
            ':nama_produk'     => normalize_title($row[$idx['Nama_Produk']] ?? ''),
            ':kategori'        => $row[$idx['Kategori']] ?? '',
            ':lokasi_toko'     => normalize_title($row[$idx['Lokasi_Toko']] ?? ''),
            ':metode_bayar'    => $row[$idx['Metode_Bayar']] ?? '',
            ':harga_satuan'    => (int) ($row[$idx['Harga_Satuan']] ?? 0),
            ':qty'             => $qty,
            ':diskon_idr'      => (int) ($row[$idx['Diskon_IDR']] ?? 0),
            ':total_penjualan' => (int) ($row[$idx['Total_Penjualan']] ?? 0),
        ]);
        $count++;
    }
    $pdo->commit();
    fclose($handle);

    $log = $pdo->prepare("INSERT INTO activity_log (kegiatan, sumber, status) VALUES (?, ?, ?)");
    $log->execute(["Import Dataset Awal ({$count} baris)", "instax_sales_transaction_2025.csv", "Sukses"]);
}

function log_activity(string $kegiatan, string $sumber = 'Sistem', string $status = 'Sukses'): void
{
    $pdo = get_db();
    $stmt = $pdo->prepare("INSERT INTO activity_log (kegiatan, sumber, status) VALUES (?, ?, ?)");
    $stmt->execute([$kegiatan, $sumber, $status]);
}

function time_ago(string $datetime): string
{
    // created_at disimpan SQLite sebagai UTC (CURRENT_TIMESTAMP), sedangkan
    // date_default_timezone di aplikasi ini di-set ke Asia/Jakarta (UTC+7).
    // Tanpa penanda " UTC" di sini, strtotime() akan salah menafsirkan string
    // tersebut sebagai waktu lokal Jakarta, menghasilkan selisih tetap 7 jam
    // meskipun aktivitasnya baru saja terjadi. Paksa parsing sebagai UTC agar akurat.
    $timestamp = strtotime($datetime . ' UTC');
    $diff = time() - $timestamp;

    if ($diff < 60) return "Baru saja";
    if ($diff < 3600) return floor($diff / 60) . " menit yang lalu";
    if ($diff < 86400) return floor($diff / 3600) . " jam yang lalu";
    if ($diff < 172800) return "Kemarin, " . date('H:i', $timestamp);
    return floor($diff / 86400) . " hari yang lalu";
}

/**
 * Konversi timestamp UTC (format SQLite CURRENT_TIMESTAMP) menjadi epoch milidetik,
 * dipakai untuk atribut data-created-at agar JS bisa menghitung "waktu lalu" secara live.
 */
function utc_to_epoch_ms(string $datetime): int
{
    return strtotime($datetime . ' UTC') * 1000;
}

function get_setting(string $key, $default = null)
{
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT svalue FROM settings WHERE skey = ?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

function set_setting(string $key, string $value): void
{
    $pdo = get_db();
    $stmt = $pdo->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue");
    $stmt->execute([$key, $value]);
}

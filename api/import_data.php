<?php
/**
 * api/import_data.php
 * Endpoint untuk meng-import file CSV / XLSX / XLS berisi data transaksi
 * ke tabel `transaksi`. Hasilnya langsung dipakai oleh algoritma Apriori
 * pada eksekusi berikutnya (tidak perlu proses tambahan).
 *
 * Mapping kolom fleksibel: header dicocokkan tanpa mempedulikan huruf besar/kecil,
 * spasi, atau underscore, terhadap beberapa kemungkinan nama kolom umum.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/XlsxReader.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized, silakan login kembali.']);
    exit;
}

if (!can('add_transaksi')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Anda tidak memiliki izin untuk mengimpor data transaksi.']);
    exit;
}

function normalize_header(string $h): string
{
    $h = strtolower(trim($h));
    $h = preg_replace('/[^a-z0-9]+/', '', $h);
    return $h;
}

// Peta beberapa kemungkinan nama header -> field internal
const HEADER_MAP = [
    'invoiceno'      => 'invoice_no', 'invoice' => 'invoice_no', 'noinvoice' => 'invoice_no', 'nomorinvoice' => 'invoice_no',
    'tanggal'        => 'tanggal', 'date' => 'tanggal', 'tgl' => 'tanggal',
    'namaproduk'     => 'nama_produk', 'produk' => 'nama_produk', 'product' => 'nama_produk', 'productname' => 'nama_produk', 'nama' => 'nama_produk',
    'kategori'       => 'kategori', 'category' => 'kategori',
    'lokasitoko'     => 'lokasi_toko', 'toko' => 'lokasi_toko', 'store' => 'lokasi_toko', 'lokasi' => 'lokasi_toko', 'kanal' => 'lokasi_toko', 'channel' => 'lokasi_toko',
    'metodebayar'    => 'metode_bayar', 'paymentmethod' => 'metode_bayar', 'metodepembayaran' => 'metode_bayar',
    'hargasatuan'    => 'harga_satuan', 'harga' => 'harga_satuan', 'price' => 'harga_satuan', 'unitprice' => 'harga_satuan',
    'qty'            => 'qty', 'quantity' => 'qty', 'jumlah' => 'qty',
    'diskonidr'      => 'diskon_idr', 'diskon' => 'diskon_idr', 'discount' => 'diskon_idr',
    'totalpenjualan' => 'total_penjualan', 'total' => 'total_penjualan', 'subtotal' => 'total_penjualan',
];

try {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File tidak ditemukan atau gagal diunggah.');
    }

    $tmpPath = $_FILES['file']['tmp_name'];
    $originalName = $_FILES['file']['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, ['csv', 'tsv', 'xlsx', 'xls'], true)) {
        throw new RuntimeException('Format file tidak didukung. Gunakan CSV, TSV, atau XLSX.');
    }

    // --- Baca file menjadi array baris mentah (array of array) ---
    $rawRows = [];
    if ($ext === 'csv' || $ext === 'tsv') {
        $delimiter = $ext === 'tsv' ? "\t" : ',';
        $handle = fopen($tmpPath, 'r');
        if (!$handle) {
            throw new RuntimeException('Gagal membaca file.');
        }
        // Deteksi delimiter otomatis jika koma tidak ditemukan di baris pertama
        $firstLine = fgets($handle);
        rewind($handle);
        if ($ext === 'csv' && substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        }
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rawRows[] = $row;
        }
        fclose($handle);
    } elseif ($ext === 'xlsx') {
        $rawRows = XlsxReader::read($tmpPath);
    } else { // .xls lama tidak didukung parser ringan ini
        throw new RuntimeException('Format .xls (Excel 97-2003) belum didukung. Silakan simpan ulang sebagai .xlsx atau .csv.');
    }

    if (count($rawRows) < 2) {
        throw new RuntimeException('File tidak berisi data (minimal header + 1 baris data).');
    }

    // --- Mapping header ---
    $headerRow = array_shift($rawRows);
    $colMap = []; // index kolom -> field internal
    foreach ($headerRow as $i => $h) {
        $norm = normalize_header((string) $h);
        if (isset(HEADER_MAP[$norm])) {
            $colMap[$i] = HEADER_MAP[$norm];
        }
    }

    if (!in_array('nama_produk', $colMap, true) || !in_array('lokasi_toko', $colMap, true)) {
        throw new RuntimeException('Kolom wajib tidak ditemukan. Pastikan file memiliki kolom seperti "Nama_Produk" dan "Lokasi_Toko" (nama kolom fleksibel, tidak case-sensitive).');
    }

    $hasInvoice = in_array('invoice_no', $colMap, true);

    $pdo = get_db();
    $stmt = $pdo->prepare("
        INSERT INTO transaksi
            (invoice_no, tanggal, nama_produk, kategori, lokasi_toko, metode_bayar,
             harga_satuan, qty, diskon_idr, total_penjualan)
        VALUES (:invoice_no, :tanggal, :nama_produk, :kategori, :lokasi_toko, :metode_bayar,
                :harga_satuan, :qty, :diskon_idr, :total_penjualan)
    ");

    $imported = 0;
    $skipped = 0;
    $autoInvoiceSeq = 0;
    $invoicePrefix = 'IMP' . date('mdHis');

    $pdo->beginTransaction();
    foreach ($rawRows as $row) {
        $data = ['invoice_no' => '', 'tanggal' => '', 'nama_produk' => '', 'kategori' => '', 'lokasi_toko' => '', 'metode_bayar' => '', 'harga_satuan' => 0, 'qty' => 1, 'diskon_idr' => 0, 'total_penjualan' => 0];

        foreach ($colMap as $idx => $field) {
            $data[$field] = $row[$idx] ?? '';
        }

        $namaProduk = trim((string) $data['nama_produk']);
        $lokasiToko = trim((string) $data['lokasi_toko']);

        if ($namaProduk === '' || $lokasiToko === '') {
            $skipped++;
            continue;
        }

        if (!$hasInvoice || trim((string) $data['invoice_no']) === '') {
            $autoInvoiceSeq++;
            $data['invoice_no'] = $invoicePrefix . '-' . str_pad((string) $autoInvoiceSeq, 4, '0', STR_PAD_LEFT);
        }

        $qty = $data['qty'] === '' ? 1 : (int) round((float) str_replace(',', '.', (string) $data['qty']));
        $harga = (int) round((float) preg_replace('/[^0-9.\-]/', '', (string) $data['harga_satuan']));
        $diskon = (int) round((float) preg_replace('/[^0-9.\-]/', '', (string) $data['diskon_idr']));
        $total = $data['total_penjualan'] !== '' ? (int) round((float) preg_replace('/[^0-9.\-]/', '', (string) $data['total_penjualan'])) : ($harga * max(1, $qty) - $diskon);

        $stmt->execute([
            ':invoice_no'      => trim((string) $data['invoice_no']),
            ':tanggal'         => trim((string) $data['tanggal']) ?: date('n/j/Y'),
            ':nama_produk'     => normalize_title($namaProduk),
            ':kategori'        => trim((string) $data['kategori']) ?: 'Lainnya',
            ':lokasi_toko'     => normalize_title($lokasiToko),
            ':metode_bayar'    => trim((string) $data['metode_bayar']) ?: 'Import',
            ':harga_satuan'    => $harga,
            ':qty'             => max(1, $qty),
            ':diskon_idr'      => $diskon,
            ':total_penjualan' => max(0, $total),
        ]);
        $imported++;
    }
    $pdo->commit();

    // Sinkronkan master toko, kategori, & produk dengan data baru.
    // Kategori & produk sekarang terikat ke toko tertentu (toko_id), jadi
    // dikelompokkan per (nama, toko) -- bukan lagi per nama saja secara
    // global -- supaya tidak lagi muncul sebagai "Tanpa toko" setelah import.
    $tokoStmt = $pdo->prepare("INSERT OR IGNORE INTO toko (nama, tipe) VALUES (?, 'Marketplace')");
    foreach ($pdo->query("SELECT DISTINCT lokasi_toko FROM transaksi")->fetchAll() as $r) {
        $tokoStmt->execute([$r['lokasi_toko']]);
    }

    $tokoIdStmt = $pdo->prepare("SELECT id FROM toko WHERE nama = ?");
    $katIdStmt = $pdo->prepare("SELECT id FROM kategori WHERE nama = ? AND toko_id = ?");
    $katInsertStmt = $pdo->prepare("INSERT OR IGNORE INTO kategori (nama, toko_id) VALUES (?, ?)");
    $produkStmt = $pdo->prepare("INSERT OR IGNORE INTO produk (nama, kategori_id, toko_id, harga_default) VALUES (?, ?, ?, ?)");

    $produkRows = $pdo->query("
        SELECT nama_produk, kategori, lokasi_toko, AVG(harga_satuan) AS harga
        FROM transaksi
        WHERE nama_produk IS NOT NULL AND nama_produk != ''
          AND lokasi_toko IS NOT NULL AND lokasi_toko != ''
        GROUP BY nama_produk, lokasi_toko
    ")->fetchAll();

    foreach ($produkRows as $r) {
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

    log_activity("Import Dataset: {$originalName} ({$imported} baris, {$skipped} dilewati)", 'Import Data', $imported > 0 ? 'Sukses' : 'Gagal');

    echo json_encode([
        'ok'        => true,
        'imported'  => $imported,
        'skipped'   => $skipped,
        'filename'  => $originalName,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    log_activity('Import Dataset Gagal: ' . $e->getMessage(), 'Import Data', 'Gagal');
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}

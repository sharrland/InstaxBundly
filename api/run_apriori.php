<?php
/**
 * api/run_apriori.php
 * Endpoint AJAX: jalankan algoritma Apriori sesuai parameter dari form,
 * lalu kembalikan hasil dalam format JSON untuk dirender di apriori.php.
 *
 * Parameter (GET/POST):
 *   toko            string  ("all" atau nama toko spesifik)
 *   min_support     float   (0 - 1)
 *   min_confidence  float   (0 - 1)
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/Apriori.php';
require_once __DIR__ . '/../includes/data.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized, silakan login kembali.']);
    exit;
}

try {
    $toko = $_REQUEST['toko'] ?? 'all';
    $minSupport = isset($_REQUEST['min_support']) ? (float) $_REQUEST['min_support'] : 0.1;
    $minConfidence = isset($_REQUEST['min_confidence']) ? (float) $_REQUEST['min_confidence'] : 0.5;

    // Batas aman parameter (longgar supaya basket kecil tetap bisa terdeteksi)
    $minSupport = max(0.001, min(1, $minSupport));
    $minConfidence = max(0.01, min(1, $minConfidence));

    $rows = get_rows_for_basket($toko === 'all' ? null : $toko);
    $basket = Apriori::buildBasketFromRows($rows);

    $apriori = new Apriori($basket, $minSupport, $minConfidence, 3);
    $result = $apriori->run();

    $rules = array_map(function ($r) {
        return [
            'antecedent' => $r['antecedent'],
            'consequent' => $r['consequent'],
            'support'    => $r['support'],
            'confidence' => $r['confidence'],
            'lift'       => $r['lift'],
        ];
    }, $result['rules']);

    echo json_encode([
        'ok'               => true,
        'toko'             => $toko,
        'min_support'      => $minSupport,
        'min_confidence'   => $minConfidence,
        'total_transaksi'  => $result['total_transaksi'],
        'total_itemsets'   => count($result['frequent_itemsets']),
        'rules'            => $rules,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
}

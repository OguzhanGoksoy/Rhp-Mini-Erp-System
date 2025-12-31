<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require "config.php"; // içinde $pdo var

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

$cariId = isset($input['cariId']) ? (int)$input['cariId'] : 0;

if ($cariId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz cariId'
    ]);
    exit;
}

try {
    // 1) SATIŞ TOPLAMI (sale_items.total)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(si.total), 0) AS satisToplam
        FROM sale_items si
        INNER JOIN sales s ON s.id = si.sale_id
        WHERE s.cari_id = :cid
    ");
    $stmt->execute([':cid' => $cariId]);
    $row = $stmt->fetch();
    $satisToplam = $row ? (float)$row['satisToplam'] : 0.0;

    // 2) TAHSİLAT TOPLAMI (tahsilatlar.amount)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(t.amount), 0) AS tahsilatToplam
        FROM tahsilatlar t
        WHERE t.cari_id = :cid
    ");
    $stmt->execute([':cid' => $cariId]);
    $row = $stmt->fetch();
    $tahsilatToplam = $row ? (float)$row['tahsilatToplam'] : 0.0;

    // 3) ALIŞ TOPLAMI (purchase_items.total)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(pi.total), 0) AS alisToplam
        FROM purchase_items pi
        INNER JOIN purchases p ON p.id = pi.purchase_id
        WHERE p.cari_id = :cid
    ");
    $stmt->execute([':cid' => $cariId]);
    $row = $stmt->fetch();
    $alisToplam = $row ? (float)$row['alisToplam'] : 0.0;

    // 4) TEDİYE TOPLAMI (tediyeler.tutar)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(td.tutar), 0) AS tediyeToplam
        FROM tediyeler td
        WHERE td.cari_id = :cid
    ");
    $stmt->execute([':cid' => $cariId]);
    $row = $stmt->fetch();
    $tediyeToplam = $row ? (float)$row['tediyeToplam'] : 0.0;

    // BORÇ = (SATIŞ + TEDİYE) - (TAHSİLAT + ALIŞ)
    $balance = ($satisToplam + $tediyeToplam) - ($tahsilatToplam + $alisToplam);

    echo json_encode([
        'success'        => true,
        'balance'        => $balance,
        'satisToplam'    => $satisToplam,
        'tahsilatToplam' => $tahsilatToplam,
        'alisToplam'     => $alisToplam,
        'tediyeToplam'   => $tediyeToplam
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Hesaplama hatası: ' . $e->getMessage()
    ]);
}

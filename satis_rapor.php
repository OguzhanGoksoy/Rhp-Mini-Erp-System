<?php
// satis_rapor.php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

// ---- Input al ----
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$cariId    = isset($data['cariId'])    ? trim($data['cariId'])    : '';
$startDate = isset($data['startDate']) ? trim($data['startDate']) : '';
$endDate   = isset($data['endDate'])   ? trim($data['endDate'])   : '';

// ---- Sorgu ----
// alisFiyat için: ürünün, satış tarihine kadar olan SON alış fiyatı
$sql = "
    SELECT
        si.id            AS itemId,
        s.date           AS date,
        c.name           AS cariName,
        p.name           AS productName,
        p.barcode        AS barcode,
        si.qty           AS qty,
        si.price         AS price,
        si.kdv_oran      AS kdv_oran,
        si.net_total     AS net_total,
        si.kdv_tutar     AS kdv_tutar,
        si.total         AS total,
        COALESCE(
            (
                SELECT pi.price
                FROM purchase_items pi
                INNER JOIN purchases pur ON pi.purchase_id = pur.id
                WHERE pi.product_id = si.product_id
                  AND pur.date <= s.date
                ORDER BY pur.date DESC, pi.id DESC
                LIMIT 1
            ),
            0
        ) AS alisFiyat
    FROM sale_items si
    INNER JOIN sales s      ON si.sale_id = s.id
    INNER JOIN cariler c    ON s.cari_id = c.id
    INNER JOIN products p   ON si.product_id = p.id
    WHERE 1 = 1
";

$params = [];

if ($cariId !== '') {
    $sql .= " AND s.cari_id = :cariId";
    $params[':cariId'] = $cariId;
}

if ($startDate !== '') {
    $sql .= " AND s.date >= :startDate";
    $params[':startDate'] = $startDate . ' 00:00:00';
}

if ($endDate !== '') {
    $sql .= " AND s.date <= :endDate";
    $params[':endDate'] = $endDate . ' 23:59:59';
}

$sql .= " ORDER BY s.date DESC, si.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Frontend doğrudan array bekliyor, success=false değilse sorun yok
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Sorgu hatası: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

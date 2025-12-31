<?php
// alis_rapor_api.php
header('Content-Type: application/json; charset=utf-8');
require "config.php";

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$cariId    = isset($data['cariId'])    ? (int)$data['cariId']    : 0;
$startDate = isset($data['startDate']) ? trim($data['startDate']) : '';
$endDate   = isset($data['endDate'])   ? trim($data['endDate'])   : '';

// ALIŞ RAPORU MANTIĞI:
// purchase_items.price  = ALIŞ BİRİM FİYATI
// purchase_items.kdv_oran  = KDV oranı (%)
// purchase_items.net_total = KDV hariç satır toplamı
// purchase_items.kdv_tutar = satır KDV tutarı
// purchase_items.total     = KDV dahil satır toplamı (isteğe bağlı)
// products.price           = satış birim fiyatı (bilgi amaçlı)
$sql = "
    SELECT
        pi.id        AS itemId,
        p.date       AS date,
        c.name       AS cariName,
        pr.name      AS productName,
        pr.barcode   AS barcode,
        pi.qty       AS qty,

        pi.price     AS price,        -- ALIŞ BİRİM FİYATI
        pr.price     AS sales_price,  -- ÜRÜN SATIŞ FİYATI (bilgi amaçlı)

        pi.kdv_oran  AS kdv_oran,     -- KDV ORANI (%)
        pi.net_total AS net_total,    -- KDV HARİÇ SATIR TOPLAMI
        pi.kdv_tutar AS kdv_tutar,    -- KDV TUTARI
        pi.total     AS total         -- KDV DAHİL SATIR TOPLAMI
    FROM purchase_items pi
    INNER JOIN purchases p ON p.id  = pi.purchase_id
    LEFT JOIN cariler   c  ON c.id  = p.cari_id
    LEFT JOIN products  pr ON pr.id = pi.product_id
    WHERE 1=1
";

$params = [];

if ($cariId > 0) {
    $sql .= " AND p.cari_id = :cariId";
    $params[':cariId'] = $cariId;
}
if ($startDate !== '') {
    $sql .= " AND DATE(p.date) >= :startDate";
    $params[':startDate'] = $startDate;
}
if ($endDate !== '') {
    $sql .= " AND DATE(p.date) <= :endDate";
    $params[':endDate'] = $endDate;
}

$sql .= " ORDER BY p.date DESC, pi.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tipleri netleştirelim
    foreach ($rows as &$r) {
        $r['qty']        = (int)   $r['qty'];
        $r['price']      = isset($r['price'])       ? (float)$r['price']      : 0.0; // alış fiyatı
        $r['total']      = isset($r['total'])       ? (float)$r['total']      : 0.0; // KDV dahil satır toplamı

        if (isset($r['sales_price'])) {
            $r['sales_price'] = (float)$r['sales_price']; // ürün satış fiyatı (opsiyonel)
        }

        $r['kdv_oran']   = isset($r['kdv_oran'])   ? (float)$r['kdv_oran']   : 0.0;
        $r['net_total']  = isset($r['net_total'])  ? (float)$r['net_total']  : 0.0;
        $r['kdv_tutar']  = isset($r['kdv_tutar'])  ? (float)$r['kdv_tutar']  : 0.0;
    }
    unset($r);

    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Sorgu hatası: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

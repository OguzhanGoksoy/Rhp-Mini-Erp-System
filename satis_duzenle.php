<?php
// satis_duzenle.php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$itemId = isset($data['itemId']) ? (int)$data['itemId'] : 0;
$date   = isset($data['date'])   ? trim($data['date'])   : '';
$qty    = isset($data['qty'])    ? (float)$data['qty']   : 0;
$price  = isset($data['price'])  ? (float)$data['price'] : 0;
// KDV oranı istekte varsa onu da al
$kdvOranInput = array_key_exists('kdvOran', $data) ? (float)$data['kdvOran'] : null;

if ($itemId <= 0 || $date === '' || $qty <= 0 || $price < 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz veri.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    // İlgili satırın sale_id ve mevcut kdv_oran bilgisini alalım
    $stmt = $pdo->prepare("SELECT sale_id, kdv_oran FROM sale_items WHERE id = :id FOR UPDATE");
    $stmt->execute([':id' => $itemId]);
    $row = $stmt->fetch();

    if (!$row) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Kayıt bulunamadı.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $saleId   = (int)$row['sale_id'];
    $kdvOran  = $kdvOranInput !== null ? $kdvOranInput : (float)$row['kdv_oran'];
    if ($kdvOran < 0) {
        $kdvOran = 0;
    }

    // Sales tablosundaki tarihi güncelle
    $stmt = $pdo->prepare("UPDATE sales SET date = :date WHERE id = :sale_id");
    $stmt->execute([
        ':date'    => $date . ' 00:00:00',
        ':sale_id' => $saleId
    ]);

    // KDV hesapları
    // Varsayım: price = KDV dahil birim satış fiyatı
    $toplamBrut = $qty * $price;

    if ($kdvOran > 0) {
        $netTotal = $toplamBrut / (1 + $kdvOran / 100);
        $kdvTutar = $toplamBrut - $netTotal;
    } else {
        $netTotal = $toplamBrut;
        $kdvTutar = 0;
    }

    // sale_items güncelle
    $stmt = $pdo->prepare("
        UPDATE sale_items
        SET qty       = :qty,
            price     = :price,
            kdv_oran  = :kdv_oran,
            net_total = :net_total,
            kdv_tutar = :kdv_tutar,
            total     = :total
        WHERE id = :id
    ");

    $stmt->execute([
        ':qty'       => $qty,
        ':price'     => $price,
        ':kdv_oran'  => $kdvOran,
        ':net_total' => $netTotal,
        ':kdv_tutar' => $kdvTutar,
        ':total'     => $toplamBrut,
        ':id'        => $itemId
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Satış satırı güncellendi.'
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Güncelleme hatası: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

<?php
// alis_duzenle.php
header('Content-Type: application/json; charset=utf-8');
require "config.php";

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$itemId = isset($data['itemId']) ? (int)$data['itemId'] : 0;
$date   = isset($data['date'])   ? trim($data['date'])   : '';
$qty    = isset($data['qty'])    ? (float)$data['qty']   : 0;
$price  = isset($data['price'])  ? (float)$data['price'] : 0;
// KDV ORANI İSTEKTEN DE ALINIYOR
$kdvOranInput = array_key_exists('kdvOran', $data) ? (float)$data['kdvOran'] : null;

if ($itemId <= 0 || $date === '' || $qty <= 0 || $price < 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz veri (id, tarih, miktar veya fiyat).'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    // Eski satırı çek (eski KDV oranını da alıyoruz)
    $stmt = $pdo->prepare("
        SELECT purchase_id, product_id, qty, kdv_oran
        FROM purchase_items
        WHERE id = :id
        FOR UPDATE
    ");
    $stmt->execute([':id' => $itemId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Alış satırı bulunamadı.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $purchaseId = (int)$row['purchase_id'];
    $productId  = (int)$row['product_id'];
    $oldQty     = (float)$row['qty'];

    // KDV oranını: eğer istekten geldiyse onu kullan, yoksa eskisini kullan
    $kdvOran = $kdvOranInput !== null ? $kdvOranInput : (float)$row['kdv_oran'];
    if ($kdvOran < 0) {
        $kdvOran = 0;
    }

    $newQty   = $qty;
    $newPrice = $price;

    // Satır toplamı (KDV dahil)
    $newTotal = $newQty * $newPrice;

    // KDV hesapları
    // Varsayım: price = KDV dahil birim alış fiyatı
    if ($kdvOran > 0) {
        $netTotal = $newTotal / (1 + $kdvOran / 100);
        $kdvTutar = $newTotal - $netTotal;
    } else {
        $netTotal = $newTotal;
        $kdvTutar = 0;
    }

    // Stok farkını hesapla (alış olduğu için stok += diffQty)
    $diffQty = $newQty - $oldQty;

    // purchase_items güncelle
    $stmt = $pdo->prepare("
        UPDATE purchase_items
        SET qty       = :qty,
            price     = :price,
            kdv_oran  = :kdv_oran,
            net_total = :net_total,
            kdv_tutar = :kdv_tutar,
            total     = :total
        WHERE id = :id
    ");
    $stmt->execute([
        ':qty'       => $newQty,
        ':price'     => $newPrice,
        ':kdv_oran'  => $kdvOran,
        ':net_total' => $netTotal,
        ':kdv_tutar' => $kdvTutar,
        ':total'     => $newTotal,
        ':id'        => $itemId
    ]);

    // purchases tarihini güncelle (YYYY-MM-DD 00:00:00 formatında)
    $stmt = $pdo->prepare("
        UPDATE purchases
        SET date = :date
        WHERE id = :pid
    ");
    $stmt->execute([
        ':date' => $date . ' 00:00:00',
        ':pid'  => $purchaseId
    ]);

    // Stok güncelle
    $stmt = $pdo->prepare("
        UPDATE products
        SET stock = stock + :diff
        WHERE id = :prd
    ");
    $stmt->execute([
        ':diff' => $diffQty,
        ':prd'  => $productId
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Alış satırı güncellendi.'
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Güncelleme hatası: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

<?php
// alis_sil.php
header('Content-Type: application/json; charset=utf-8');
require "config.php";

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$id = isset($data['id']) ? (int)$data['id'] : 0;

if ($id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz id.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    // Önce silinecek satır bilgilerini al
    $stmt = $pdo->prepare("
        SELECT purchase_id, product_id, qty
        FROM purchase_items
        WHERE id = :id
        FOR UPDATE
    ");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Kayıt bulunamadı.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $purchaseId = (int)$row['purchase_id'];
    $productId  = (int)$row['product_id'];
    $qty        = (float)$row['qty'];

    // Stoktan düş (alış daha önce stock += qty yapmıştı)
    $stmt = $pdo->prepare("
        UPDATE products
        SET stock = stock - :qty
        WHERE id = :prd
    ");
    $stmt->execute([
        ':qty' => $qty,
        ':prd' => $productId
    ]);

    // purchase_items satırını sil
    $stmt = $pdo->prepare("DELETE FROM purchase_items WHERE id = :id");
    $stmt->execute([':id' => $id]);

    // Bu alış fişine ait başka satır kaldı mı?
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS cnt
        FROM purchase_items
        WHERE purchase_id = :pid
    ");
    $stmt->execute([':pid' => $purchaseId]);
    $countRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $count    = $countRow ? (int)$countRow['cnt'] : 0;

    if ($count === 0) {
        // Hiç satır kalmadıysa purchases kaydını da silelim (opsiyonel)
        $stmt = $pdo->prepare("DELETE FROM purchases WHERE id = :pid");
        $stmt->execute([':pid' => $purchaseId]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Alış kaydı silindi.'
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Silme hatası: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

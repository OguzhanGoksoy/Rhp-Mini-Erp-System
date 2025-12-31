<?php
// satis_sil.php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

// ---- Input al ----
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$itemId = isset($data['id']) ? (int)$data['id'] : 0;

if ($itemId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz satır ID.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    // İlgili satır için sale_id al
    $stmt = $pdo->prepare("SELECT sale_id FROM sale_items WHERE id = :id");
    $stmt->execute([':id' => $itemId]);
    $row = $stmt->fetch();

    if (!$row) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Silinecek kayıt bulunamadı.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $saleId = (int)$row['sale_id'];

    // Satırı sil
    $stmt = $pdo->prepare("DELETE FROM sale_items WHERE id = :id");
    $stmt->execute([':id' => $itemId]);

    // Bu sale_id'ye bağlı başka satır kaldı mı?
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM sale_items WHERE sale_id = :sale_id");
    $stmt->execute([':sale_id' => $saleId]);
    $cntRow = $stmt->fetch();

    if ($cntRow && (int)$cntRow['cnt'] === 0) {
        // Fişte satır kalmadı, sales'ten de sil
        $stmt = $pdo->prepare("DELETE FROM sales WHERE id = :sale_id");
        $stmt->execute([':sale_id' => $saleId]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Satış satırı silindi.'
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Silme hatası: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

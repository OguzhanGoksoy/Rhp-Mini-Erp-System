<?php
header('Content-Type: application/json; charset=utf-8');

require "config.php"; // $pdo buradan geliyor

// Gelen JSON verisini al
$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

$id = isset($data["id"]) ? (int)$data["id"] : 0;

if ($id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Geçersiz ürün ID"
    ]);
    exit;
}

try {
    // 1) Bu ürün herhangi bir satışta kullanılmış mı?
    $check = $pdo->prepare("SELECT COUNT(*) AS cnt FROM sale_items WHERE product_id = ?");
    $check->execute([$id]);
    $row = $check->fetch();

    if ($row && (int)$row["cnt"] > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Bu ürün geçmiş satışlarda kullanıldığı için silinemez."
        ]);
        exit;
    }

    // 2) Kullanılmamışsa ürün kaydını silelim
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode([
            "success" => false,
            "message" => "Silinecek ürün bulunamadı."
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "Ürün silindi."
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Silme hatası: " . $e->getMessage()
    ]);
}

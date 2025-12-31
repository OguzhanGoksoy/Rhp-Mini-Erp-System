<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php";

try {
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz JSON veri"
        ]);
        exit;
    }

    $id    = $data["id"]    ?? 0;
    $qty   = $data["qty"]   ?? 0;
    $price = $data["price"] ?? 0;

    if (!$id) {
        echo json_encode([
            "success" => false,
            "message" => "Geçersiz ID"
        ]);
        exit;
    }

    $qty   = (float)$qty;
    $price = (float)$price;
    $total = $qty * $price;

    $stmt = $pdo->prepare("
        UPDATE sale_items 
        SET qty = ?, price = ?, total = ?
        WHERE id = ?
    ");
    $ok = $stmt->execute([$qty, $price, $total, $id]);

    echo json_encode([
        "success" => $ok,
        "message" => $ok ? "Satış başarıyla güncellendi" : "Güncelleme başarısız"
    ]);
} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "message" => "Sunucu hatası: " . $e->getMessage()
    ]);
}

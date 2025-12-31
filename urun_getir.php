<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php";

try {

    // barkod parametresi yoksa
    if (!isset($_GET["barcode"])) {
        echo json_encode(["success" => false, "found" => false]);
        exit;
    }

    $barcode = trim($_GET["barcode"]);
    if ($barcode === "") {
        echo json_encode(["success" => false, "found" => false]);
        exit;
    }

    // Veritabanından barkoda göre ürünü çek
    $stmt = $pdo->prepare("SELECT id, name, barcode, price, stock FROM products WHERE barcode = ? LIMIT 1");
    $stmt->execute([$barcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        echo json_encode([
            "success" => true,
            "found"   => true,
            "product" => $product
        ]);
    } else {
        echo json_encode([
            "success" => true,
            "found"   => false
        ]);
    }

} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "found"   => false,
        "error"   => $e->getMessage()
    ]);
}

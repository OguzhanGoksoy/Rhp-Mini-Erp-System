<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php"; // $pdo buradan geliyor

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Geçersiz veri"
    ]);
    exit;
}

$name    = trim($data["name"]    ?? "");
$barcode = trim($data["barcode"] ?? "");

// Üst formdan şu an 0 gönderiyoruz ama yine de alalım:
$price = isset($data["price"]) ? floatval($data["price"]) : 0;
$stock = isset($data["stock"]) ? intval($data["stock"])   : 0;

// Sadece isim ve barkod zorunlu olsun
if ($name === "" || $barcode === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Ürün adı ve barkod boş olamaz"
    ]);
    exit;
}

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1) Bu barkoddan ürün var mı?
    $check = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE barcode = ? LIMIT 1");
    $check->execute([$barcode]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // VARSA: sadece adı güncelle, istersen fiyat / stok da dokun
        $newName  = $name;
        $newPrice = $existing["price"];
        $newStock = $existing["stock"];

        // Eğer frontend'den >0 fiyat geldi ise fiyatı güncelle
        if ($price > 0) {
            $newPrice = $price;
        }

        // Eğer frontend'den >0 stok geldiyse stoğa ekle
        if ($stock > 0) {
            $newStock = $existing["stock"] + $stock;
        }

        $update = $pdo->prepare("
            UPDATE products
               SET name  = ?,
                   price = ?,
                   stock = ?
             WHERE id    = ?
        ");
        $update->execute([$newName, $newPrice, $newStock, $existing["id"]]);

        echo json_encode([
            "success"      => true,
            "message"      => "Mevcut ürün güncellendi",
            "id"           => (int)$existing["id"],
            "updatedStock" => (int)$newStock
        ]);
    } else {
        // YOKSA: yeni ürün ekle
        $insert = $pdo->prepare("
            INSERT INTO products (name, barcode, price, stock)
            VALUES (?, ?, ?, ?)
        ");
        $insert->execute([
            $name,
            $barcode,
            $price,
            $stock
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Yeni ürün kaydedildi",
            "id"      => (int)$pdo->lastInsertId()
        ]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Sunucu hatası: " . $e->getMessage()
    ]);
}

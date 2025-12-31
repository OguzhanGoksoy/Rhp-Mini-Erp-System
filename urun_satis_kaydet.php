<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php";

// Ekrana PHP uyarısı / hatası basmasın, JSON'u bozmasın:
ini_set('display_errors', 0);
error_reporting(E_ALL);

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

    $cariId = $data["cariId"] ?? "";
    $items  = $data["items"]  ?? [];

    if ($cariId === "" || !is_array($items) || count($items) === 0) {
        echo json_encode([
            "success" => false,
            "message" => "Eksik veri (cari veya ürün listesi yok)."
        ]);
        exit;
    }

    $pdo->beginTransaction();

    // 1) sales tablosuna ekle
    $stmt = $pdo->prepare("INSERT INTO sales (cari_id, date) VALUES (?, NOW())");
    $stmt->execute([$cariId]);
    $saleId = $pdo->lastInsertId();

    // 2) yardımcı statement'lar
    // ÜRÜNÜ STOK İLE BİRLİKTE BUL
    $findProductStmt = $pdo->prepare("
        SELECT id, stock 
        FROM products 
        WHERE barcode = ? 
        LIMIT 1
    ");

    $insertItemStmt  = $pdo->prepare("
        INSERT INTO sale_items (sale_id, product_id, qty, price, total)
        VALUES (?, ?, ?, ?, ?)
    ");

    // STOK GÜNCELLEME STATEMENT'I
    $updateStockStmt = $pdo->prepare("
        UPDATE products
        SET stock = stock - ?
        WHERE id = ?
    ");

    foreach ($items as $item) {
        $barcode = $item["barcode"] ?? "";
        $qty     = isset($item["qty"])   ? (float)$item["qty"]   : 0;
        $price   = isset($item["price"]) ? (float)$item["price"] : 0;
        $total   = $qty * $price;

        if ($barcode === "" || $qty <= 0) {
            throw new Exception("Geçersiz ürün satırı (barkod veya miktar hatalı).");
        }

        // ürün id + stok bul
        $findProductStmt->execute([$barcode]);
        $product = $findProductStmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("Barkod bulunamadı: " . $barcode);
        }

        $productId = (int)$product["id"];
        $currentStock = isset($product["stock"]) ? (float)$product["stock"] : 0;

        // İstersen stok kontrolü yap (eksiye düşmesin)
        if ($currentStock < $qty) {
            throw new Exception("Yeterli stok yok. Barkod: {$barcode}, Stok: {$currentStock}, İstenen: {$qty}");
        }

        // 2a) satış satırını kaydet
        $insertItemStmt->execute([
            $saleId,
            $productId,
            $qty,
            $price,
            $total
        ]);

        // 2b) stok düş
        $updateStockStmt->execute([
            $qty,
            $productId
        ]);
    }

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Satış başarıyla kaydedildi.",
        "saleId"  => $saleId
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // HATA DURUMUNDA BİLE SADECE JSON DÖNDÜR!
    echo json_encode([
        "success" => false,
        "message" => "Satış kaydedilemedi: " . $e->getMessage()
    ]);
}

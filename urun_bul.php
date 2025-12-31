<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php";

$data = json_decode(file_get_contents("php://input"), true);
$barcode = $data["barcode"] ?? "";

if ($barcode === "") {
    echo json_encode([
        "success" => false,
        "message" => "Barkod boş olamaz"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // ÜRÜN + SON ALIŞ FİYATI (purchase_items.price) + SATIŞ FİYATI (products.price)
    $sql = "
        SELECT
            p.id,
            p.name,
            p.barcode,
            p.price AS price,  -- SATIŞ FİYATI
            COALESCE(
                (
                    SELECT pi.price
                    FROM purchase_items pi
                    WHERE pi.product_id = p.id
                    ORDER BY pi.id DESC
                    LIMIT 1
                ),
                0
            ) AS cost_price    -- SON ALIŞ FİYATI (yoksa 0)
        FROM products p
        WHERE p.barcode = ?
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$barcode]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        echo json_encode([
            "success" => false,
            "message" => "Bu barkoda ait ürün bulunamadı."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Tipleri netleştirmek istersen:
    $product['price']      = (float)$product['price'];      // satış
    $product['cost_price'] = (float)$product['cost_price']; // alış
    $product['success']    = true;

    echo json_encode($product, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "message" => "Hata: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

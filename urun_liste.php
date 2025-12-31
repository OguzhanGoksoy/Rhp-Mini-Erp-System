<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php";

// Hata çıktıları JSON'u bozmasın
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    /*
     * SATIŞ FİYATI  -> products.price
     * ALIŞ FİYATI   -> purchase_items.price (ilgili ürün için EN SON alış)
     */

    $sql = "
        SELECT
            p.id,
            p.name,
            p.barcode,
            p.price AS price,      -- SABİT SATIŞ FİYATI (products.price)
            p.stock,               -- STOK
            COALESCE(
                (
                    SELECT pi.price
                    FROM purchase_items pi
                    WHERE pi.product_id = p.id
                    ORDER BY pi.id DESC
                    LIMIT 1
                ),
                0
            ) AS cost_price        -- SON ALIŞ FİYATI (yoksa 0)
        FROM products p
        ORDER BY p.name ASC
    ";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($rows);
} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "message" => "Ürünler alınamadı: " . $e->getMessage()
    ]);
}

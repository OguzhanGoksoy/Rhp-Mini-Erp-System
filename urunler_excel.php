<?php
require "config.php";

// Excel dosyası olarak indirmesi için header'lar
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=urunler_" . date("Y-m-d") . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Başlık satırı
echo "Ürün Adı\tBarkod\tBirim Fiyat\tStok\n";

// Veritabanından ürünleri çek
$stmt = $pdo->query("SELECT name, barcode, price, stock FROM products ORDER BY name ASC");

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    // Tab ve satır sonu bozmasın diye basit temizleme
    $name    = str_replace(["\t", "\n", "\r"], " ", $row["name"]);
    $barcode = str_replace(["\t", "\n", "\r"], " ", $row["barcode"]);
    $price   = $row["price"];
    $stock   = $row["stock"];

    echo $name . "\t" . $barcode . "\t" . $price . "\t" . $stock . "\n";
}

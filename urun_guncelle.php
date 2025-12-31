<?php
header("Content-Type: application/json; charset=utf-8");
require "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$id      = $data["id"]      ?? 0;
$name    = $data["name"]    ?? "";
$barcode = $data["barcode"] ?? "";
$price   = $data["price"]   ?? 0;
$stock   = $data["stock"]   ?? 0;

if (!$id || $name === "" || $barcode === "") {
    echo json_encode(["success" => false, "message" => "Eksik veri"]);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE products
    SET name = ?, barcode = ?, price = ?, stock = ?
    WHERE id = ?
");
$ok = $stmt->execute([$name, $barcode, $price, $stock, $id]);

echo json_encode([
    "success" => $ok,
    "message" => $ok ? "Ürün güncellendi" : "Güncelleme başarısız"
]);

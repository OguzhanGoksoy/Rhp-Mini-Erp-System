<?php
header("Content-Type: application/json");
require "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$fullName  = trim($data["fullName"] ?? "");
$company   = trim($data["company"] ?? "");
$taxId     = trim($data["taxId"] ?? "");
$country   = trim($data["country"] ?? "");
$city      = trim($data["city"] ?? "");
$district  = trim($data["district"] ?? "");
$address   = trim($data["address"] ?? "");
$taxOffice = trim($data["taxOffice"] ?? "");

if ($fullName === "" && $company === "") {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Ad Soyad veya İş Yeri adı dolu olmalı"]);
    exit;
}

$name = $company !== "" ? $company : $fullName;

$stmt = $pdo->prepare("
    INSERT INTO cariler 
    (name, full_name, company, tax_id, country, city, district, address, tax_office)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $name, $fullName, $company, $taxId, $country, $city, $district, $address, $taxOffice
]);

echo json_encode([
    "success" => true,
    "message" => "Cari kaydedildi",
    "id"      => $pdo->lastInsertId()
]);

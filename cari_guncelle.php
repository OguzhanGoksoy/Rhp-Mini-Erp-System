<?php
header("Content-Type: application/json");
require "config.php";

$data = json_decode(file_get_contents("php://input"), true);

$id       = intval($data["id"] ?? 0);
$name     = trim($data["name"] ?? "");
$fullName = trim($data["fullName"] ?? "");
$company  = trim($data["company"] ?? "");
$taxId    = trim($data["taxId"] ?? "");
$country  = trim($data["country"] ?? "");
$city     = trim($data["city"] ?? "");
$district = trim($data["district"] ?? "");
$taxOffice= trim($data["taxOffice"] ?? "");

if ($id <= 0 || $name === "") {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Veriler hatalı"]);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE cariler
    SET name = ?, full_name = ?, company = ?, tax_id = ?, country = ?, city = ?, district = ?, tax_office = ?
    WHERE id = ?
");
$stmt->execute([$name, $fullName, $company, $taxId, $country, $city, $district, $taxOffice, $id]);

echo json_encode(["success" => true, "message" => "Cari güncellendi"]);

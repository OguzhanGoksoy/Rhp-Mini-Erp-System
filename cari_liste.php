<?php
header("Content-Type: application/json");
require "config.php";

$stmt = $pdo->query("
    SELECT id, name, full_name, company, tax_id, country, city, district, address, tax_office
    FROM cariler
    ORDER BY name ASC
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows);

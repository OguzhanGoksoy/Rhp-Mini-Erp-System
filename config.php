<?php
$host = "localhost";
$db   = "stok_app";
$user = "root";
$pass = "gfdsal09";

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    header("Content-Type: application/json; charset=utf-8");
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Veritabanı bağlantı hatası: " . $e->getMessage()
    ]);
    exit;
}

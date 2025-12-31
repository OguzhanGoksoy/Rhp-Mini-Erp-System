<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require "config.php"; // $pdo burada tanımlı

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

$id = isset($input['id']) ? (int)$input['id'] : 0;

if ($id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz tahsilat ID'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM tahsilatlar WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Tahsilat silindi'
        ]);
    } else {
        // ID yoksa
        echo json_encode([
            'success' => false,
            'message' => 'Silinecek kayıt bulunamadı'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Silme hatası: ' . $e->getMessage()
    ]);
}

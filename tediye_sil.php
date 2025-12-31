<?php
// tediye_sil.php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require "config.php"; // $pdo

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

$id = isset($input['id']) ? (int)$input['id'] : 0;

if ($id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz tediye ID'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM tediyeler WHERE id = :id");
    $ok   = $stmt->execute([':id' => $id]);

    echo json_encode([
        'success' => $ok,
        'message' => $ok ? 'Tediye silindi' : 'Silme işlemi başarısız'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Silme hatası: ' . $e->getMessage()
    ]);
}

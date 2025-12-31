<?php
// BAŞTA BOŞLUK OLMASIN!
header('Content-Type: application/json; charset=utf-8');

// Mevcut PDO bağlantısını alan dosya
require 'config.php';  // BUNU DEĞİŞTİRMEYECEKSİN

// Frontend'den gelen JSON'u al
$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

// ID kontrolü
if (!$data || !isset($data['id'])) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Geçersiz istek: Cari ID gelmedi."
    ]);
    exit;
}

$cariId = (int)$data['id'];

try {

    // 1) SATIŞ kontrolü
    $q1 = $pdo->prepare("SELECT COUNT(*) AS cnt FROM satislar WHERE cari_id = :id");
    $q1->execute([":id" => $cariId]);
    $satisCount = (int)$q1->fetch()['cnt'];

    // 2) TAHSİLAT kontrolü
    $q2 = $pdo->prepare("SELECT COUNT(*) AS cnt FROM tahsilatlar WHERE cari_id = :id");
    $q2->execute([":id" => $cariId]);
    $tahsilatCount = (int)$q2->fetch()['cnt'];

    // Hareket varsa SİLME!
    if ($satisCount > 0 || $tahsilatCount > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Bu carinin satış veya tahsilat hareketi var. Silinemez!"
        ]);
        exit;
    }

    // 3) Hareket yoksa CARİYİ SİL
    $del = $pdo->prepare("DELETE FROM cariler WHERE id = :id");
    $del->execute([":id" => $cariId]);

    echo json_encode([
        "success" => true,
        "message" => "Cari başarıyla silindi."
    ]);
    exit;

} catch (Exception $e) {

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Sunucu hatası: " . $e->getMessage()
    ]);
    exit;
}

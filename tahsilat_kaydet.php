<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Artık config.php kullanıyoruz
require "config.php";

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

$cariId   = $input['cariId']   ?? 0;
$date     = $input['date']     ?? '';
$amount   = $input['amount']   ?? 0;
$typeCode = $input['typeCode'] ?? '';
$note     = $input['note']     ?? '';

if ($cariId <= 0 || $date === '' || $amount <= 0 || $typeCode === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Eksik bilgi var'
    ]);
    exit;
}

if (strlen($date) === 10) {
    $date .= " 00:00:00";
}

try {
    // DİKKAT: artık $pdo kullanıyoruz
    $stmt = $pdo->prepare("
        INSERT INTO tahsilatlar (cari_id, tarih, amount, type_code, note)
        VALUES (:cid, :tarih, :amount, :type, :note)
    ");

    $stmt->execute([
        ':cid'   => $cariId,
        ':tarih' => $date,
        ':amount'=> $amount,
        ':type'  => $typeCode,
        ':note'  => $note
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Tahsilat kaydedildi'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Veritabanı hatası: ' . $e->getMessage()
    ]);
}

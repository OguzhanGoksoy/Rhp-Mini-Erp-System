<?php
// tediye_kaydet.php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require "config.php"; // $pdo burada

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

$cariId   = isset($input['cariId'])   ? (int)$input['cariId']   : 0;
$date     = isset($input['date'])     ? trim($input['date'])    : '';
$amount   = isset($input['amount'])   ? (float)$input['amount'] : 0;
$typeCode = isset($input['typeCode']) ? trim($input['typeCode']) : '';
$note     = isset($input['note'])     ? trim($input['note'])    : '';

if ($cariId <= 0 || $date === '' || $amount <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Cari, tarih ve tutar zorunludur.'
    ]);
    exit;
}

try {
    // tablo: tediyeler
    // kolonlar: cari_id, tarih (DATE), tutar, type_code, note
    $sql = "
        INSERT INTO tediyeler (cari_id, tarih, tutar, type_code, note)
        VALUES (:cari_id, :tarih, :tutar, :type, :note)
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':cari_id' => $cariId,
        ':tarih'   => $date,    // YYYY-MM-DD geliyor
        ':tutar'   => $amount,  // DECIMAL(12,2)
        ':type'    => $typeCode,
        ':note'    => $note
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Tediye kaydedildi'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Veritabanı hatası: ' . $e->getMessage()
    ]);
}

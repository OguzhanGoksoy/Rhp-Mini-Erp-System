<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require "config.php"; // $pdo burada

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

$cariId    = isset($input['cariId'])    ? (int)$input['cariId']    : 0;
$startDate = isset($input['startDate']) ? trim($input['startDate']) : '';
$endDate   = isset($input['endDate'])   ? trim($input['endDate'])   : '';

if ($cariId <= 0) {
    echo json_encode([]);
    exit;
}

try {
    $sql = "
        SELECT 
            t.id,
            t.tarih AS date,
            c.name AS cariName,      -- cariler tablosunda isim kolonu 'name' ise
            t.type_code AS typeCode,
            t.amount,
            t.note
        FROM tahsilatlar t
        LEFT JOIN cariler c ON c.id = t.cari_id
        WHERE t.cari_id = :cid
    ";

    $params = [':cid' => $cariId];

    if ($startDate !== '') {
        $sql .= " AND DATE(t.tarih) >= :startDate";
        $params[':startDate'] = $startDate;
    }
    if ($endDate !== '') {
        $sql .= " AND DATE(t.tarih) <= :endDate";
        $params[':endDate'] = $endDate;
    }

    $sql .= " ORDER BY t.tarih DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    echo json_encode($rows);
} catch (Exception $e) {
    echo json_encode([]);
}

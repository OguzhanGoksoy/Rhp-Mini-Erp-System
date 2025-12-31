<?php
// tediye_rapor.php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require "config.php"; // $pdo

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
            td.id,
            td.tarih AS date,
            c.name   AS cariName,
            td.type_code AS typeCode,
            td.tutar AS amount,
            td.note
        FROM tediyeler td
        INNER JOIN cariler c ON c.id = td.cari_id
        WHERE td.cari_id = :cariId
    ";

    $params = [':cariId' => $cariId];

    if ($startDate !== '') {
        $sql .= " AND DATE(td.tarih) >= :startDate";
        $params[':startDate'] = $startDate;
    }
    if ($endDate !== '') {
        $sql .= " AND DATE(td.tarih) <= :endDate";
        $params[':endDate'] = $endDate;
    }

    $sql .= " ORDER BY td.tarih DESC, td.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($rows);
} catch (Exception $e) {
    // Hata olursa boş liste döneriz, frontend bozulmaz
    echo json_encode([]);
}

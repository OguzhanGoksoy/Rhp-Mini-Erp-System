<?php
// cari_ekstre_api.php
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
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz cariId'
    ]);
    exit;
}

try {
    $movements = [];

    // Ortak param dizi
    $params = [':cid' => $cariId];

    // ------------------------------------------------------
    // 1) SATIŞLAR (sales + sale_items) → BORÇ
    // ------------------------------------------------------
    $sqlSatis = "
        SELECT 
            s.id,
            s.date AS date,
            SUM(si.total) AS amount
        FROM sales s
        INNER JOIN sale_items si ON si.sale_id = s.id
        WHERE s.cari_id = :cid
    ";
    if ($startDate !== '') {
        $sqlSatis .= " AND DATE(s.date) >= :startDate";
        $params[':startDate'] = $startDate;
    }
    if ($endDate !== '') {
        $sqlSatis .= " AND DATE(s.date) <= :endDate";
        $params[':endDate'] = $endDate;
    }
    $sqlSatis .= " GROUP BY s.id, s.date";

    $stmt = $pdo->prepare($sqlSatis);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $movements[] = [
            'id'          => (int)$r['id'],
            'date'        => $r['date'],
            'type'        => 'SATIŞ',
            'description' => 'Satış Faturası #' . $r['id'],
            'borc'        => (float)$r['amount'],  // BORÇ
            'alacak'      => 0.0
        ];
    }

    // ------------------------------------------------------
    // 2) ALIŞLAR (purchases + purchase_items) → ALACAK
    // ------------------------------------------------------
    $paramsAlis = [':cid' => $cariId];
    $sqlAlis = "
        SELECT 
            p.id,
            p.date AS date,
            SUM(pi.total) AS amount
        FROM purchases p
        INNER JOIN purchase_items pi ON pi.purchase_id = p.id
        WHERE p.cari_id = :cid
    ";
    if ($startDate !== '') {
        $sqlAlis .= " AND DATE(p.date) >= :startDate";
        $paramsAlis[':startDate'] = $startDate;
    }
    if ($endDate !== '') {
        $sqlAlis .= " AND DATE(p.date) <= :endDate";
        $paramsAlis[':endDate'] = $endDate;
    }
    $sqlAlis .= " GROUP BY p.id, p.date";

    $stmt = $pdo->prepare($sqlAlis);
    $stmt->execute($paramsAlis);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $movements[] = [
            'id'          => (int)$r['id'],
            'date'        => $r['date'],
            'type'        => 'ALIŞ',
            'description' => 'Alış Faturası #' . $r['id'],
            'borc'        => 0.0,
            'alacak'      => (float)$r['amount'] // ALACAK
        ];
    }

    // ------------------------------------------------------
    // 3) TAHSİLATLAR (tahsilatlar) → ALACAK
    // ------------------------------------------------------
    $paramsTah = [':cid' => $cariId];
    $sqlTah = "
        SELECT 
            t.id,
            t.tarih AS date,
            t.amount,
            t.type_code,
            t.note
        FROM tahsilatlar t
        WHERE t.cari_id = :cid
    ";
    if ($startDate !== '') {
        $sqlTah .= " AND DATE(t.tarih) >= :startDate";
        $paramsTah[':startDate'] = $startDate;
    }
    if ($endDate !== '') {
        $sqlTah .= " AND DATE(t.tarih) <= :endDate";
        $paramsTah[':endDate'] = $endDate;
    }

    $stmt = $pdo->prepare($sqlTah);
    $stmt->execute($paramsTah);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $desc = 'Tahsilat';
        if (!empty($r['type_code'])) {
            $desc .= ' (' . $r['type_code'] . ')';
        }
        if (!empty($r['note'])) {
            $desc .= ' - ' . $r['note'];
        }

        $movements[] = [
            'id'          => (int)$r['id'],
            'date'        => $r['date'],
            'type'        => 'TAHSİLAT',
            'description' => $desc,
            'borc'        => 0.0,
            'alacak'      => (float)$r['amount'] // ALACAK
        ];
    }

    // ------------------------------------------------------
    // 4) TEDİYELER (tediyeler) → BORÇ
    // ------------------------------------------------------
    $paramsTed = [':cid' => $cariId];
    $sqlTed = "
        SELECT
            td.id,
            td.tarih AS date,
            td.tutar AS amount,
            td.type_code,
            td.note
        FROM tediyeler td
        WHERE td.cari_id = :cid
    ";
    if ($startDate !== '') {
        $sqlTed .= " AND DATE(td.tarih) >= :startDate";
        $paramsTed[':startDate'] = $startDate;
    }
    if ($endDate !== '') {
        $sqlTed .= " AND DATE(td.tarih) <= :endDate";
        $paramsTed[':endDate'] = $endDate;
    }

    $stmt = $pdo->prepare($sqlTed);
    $stmt->execute($paramsTed);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $desc = 'Tediye';
        if (!empty($r['type_code'])) {
            $desc .= ' (' . $r['type_code'] . ')';
        }
        if (!empty($r['note'])) {
            $desc .= ' - ' . $r['note'];
        }

        $movements[] = [
            'id'          => (int)$r['id'],
            'date'        => $r['date'],
            'type'        => 'TEDİYE',
            'description' => $desc,
            'borc'        => (float)$r['amount'], // BORÇ
            'alacak'      => 0.0
        ];
    }

    // ------------------------------------------------------
    // TÜM HAREKETLERİ TARİHE GÖRE SIRALA + BAKİYE HESAPLA
    // ------------------------------------------------------
    usort($movements, function($a, $b) {
        if ($a['date'] == $b['date']) {
            return $a['id'] <=> $b['id'];
        }
        return strcmp($a['date'], $b['date']);
    });

    $balance = 0.0;
    foreach ($movements as &$m) {
        $borc   = isset($m['borc'])   ? (float)$m['borc']   : 0.0;
        $alacak = isset($m['alacak']) ? (float)$m['alacak'] : 0.0;
        $balance += $borc - $alacak;
        $m['balance'] = $balance;
    }
    unset($m);

    echo json_encode([
        'success'   => true,
        'movements' => $movements
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Ekstre hesaplama hatası: ' . $e->getMessage()
    ]);
}

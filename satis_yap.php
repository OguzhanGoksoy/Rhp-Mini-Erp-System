<?php
// satis_kaydet.php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode([
        'success' => false,
        'message' => 'Oturum bulunamadı. Tekrar giriş yapın.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require 'config.php'; // $pdo

// Sadece POST + JSON
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz istek yöntemi.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz JSON veri.',
        'debug'   => $raw
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$cariId = isset($data['cariId']) ? (int)$data['cariId'] : 0;
$items  = isset($data['items'])  ? $data['items']       : [];

if ($cariId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Cari (müşteri) seçilmemiş.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!is_array($items) || count($items) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Kaydedilecek ürün bulunamadı.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1) sales kaydı aç
    $stmt = $pdo->prepare("
        INSERT INTO sales (cari_id, date)
        VALUES (:cari_id, NOW())
    ");
    $stmt->execute([':cari_id' => $cariId]);
    $saleId = (int)$pdo->lastInsertId();

    // Ürün bulma hazırlıkları
    $stmtFindById      = $pdo->prepare("SELECT id FROM products WHERE id = :id LIMIT 1");
    $stmtFindByBarcode = $pdo->prepare("SELECT id FROM products WHERE barcode = :bc LIMIT 1");
    $stmtFindByName    = $pdo->prepare("SELECT id FROM products WHERE name = :nm LIMIT 1");

    // sale_items insert
    $stmtInsertItem = $pdo->prepare("
        INSERT INTO sale_items
            (sale_id, product_id, qty, price, kdv_oran, net_total, kdv_tutar, total)
        VALUES
            (:sale_id, :product_id, :qty, :price, :kdv_oran, :net_total, :kdv_tutar, :total)
    ");

    // stok düş
    $stmtUpdateStock = $pdo->prepare("
        UPDATE products
        SET stock = stock - :qty
        WHERE id = :product_id
    ");

    foreach ($items as $row) {
        // FRONTEND'DEN GELEN ALANLAR
        $productId   = 0;
        $qty         = isset($row['qty'])        ? (int)$row['qty']        : 0;
        $price       = isset($row['price'])      ? (float)$row['price']    : 0.0; // NET satış
        $kdvOran     = isset($row['kdv_oran'])   ? (float)$row['kdv_oran'] : 0.0;
        $barcode     = isset($row['barcode'])    ? trim($row['barcode'])   : '';
        $productName = isset($row['productName'])? trim($row['productName']): '';

        // varsa doğrudan id
        if (isset($row['productId'])) {
            $productId = (int)$row['productId'];
        } elseif (isset($row['product_id'])) {
            $productId = (int)$row['product_id'];
        }

        if ($qty <= 0) {
            throw new Exception("Ürün miktarı geçersiz.");
        }
        if ($price < 0) {
            throw new Exception("Birim fiyat negatif olamaz.");
        }

        // ÜRÜN ID YOKSA BARKODDAN / İSİMDEN BUL
        if ($productId > 0) {
            $stmtFindById->execute([':id' => $productId]);
            $p = $stmtFindById->fetch(PDO::FETCH_ASSOC);
            if (!$p) {
                throw new Exception("Ürün bulunamadı (ID: $productId).");
            }
        } else {
            if ($barcode !== '') {
                $stmtFindByBarcode->execute([':bc' => $barcode]);
                $p = $stmtFindByBarcode->fetch(PDO::FETCH_ASSOC);
                if ($p) {
                    $productId = (int)$p['id'];
                }
            }
            if ($productId === 0 && $productName !== '') {
                $stmtFindByName->execute([':nm' => $productName]);
                $p = $stmtFindByName->fetch(PDO::FETCH_ASSOC);
                if ($p) {
                    $productId = (int)$p['id'];
                }
            }
            if ($productId === 0) {
                throw new Exception("Ürün bulunamadı: " . $productName . " (Barkod: " . $barcode . ")");
            }
        }

        // STOK KONTROLÜ
        $stmtStock = $pdo->prepare("SELECT stock FROM products WHERE id = :id FOR UPDATE");
        $stmtStock->execute([':id' => $productId]);
        $stk = $stmtStock->fetch(PDO::FETCH_ASSOC);
        if (!$stk) {
            throw new Exception("Ürün stok kaydı bulunamadı (ID: $productId).");
        }
        $currentStock = (int)$stk['stock'];
        if ($currentStock < $qty) {
            throw new Exception("Yeterli stok yok. Ürün ID: $productId, Mevcut stok: $currentStock");
        }

        // KDV HESAPLARI
        $netTotal = $qty * $price;                // KDV hariç toplam
        $kdvTutar = $netTotal * ($kdvOran / 100); // KDV tutarı
        $total    = $netTotal + $kdvTutar;        // KDV dahil toplam

        // sale_items ekle
        $stmtInsertItem->execute([
            ':sale_id'    => $saleId,
            ':product_id' => $productId,
            ':qty'        => $qty,
            ':price'      => $price,
            ':kdv_oran'   => $kdvOran,
            ':net_total'  => $netTotal,
            ':kdv_tutar'  => $kdvTutar,
            ':total'      => $total
        ]);

        // stok düş
        $stmtUpdateStock->execute([
            ':qty'        => $qty,
            ':product_id' => $productId
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Satış başarıyla kaydedildi.',
        'sale_id' => $saleId
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Kayıt sırasında hata: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

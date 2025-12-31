<?php
// urun_alis_kaydet.php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Giriş kontrolü (senin sistemindeki standart)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode([
        'success' => false,
        'message' => 'Oturum bulunamadı. Tekrar giriş yapın.'
    ]);
    exit;
}

require 'config.php'; // $pdo

// Sadece POST + JSON
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz istek yöntemi.'
    ]);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    echo json_encode([
        'success' => false,
        'message' => 'Geçersiz JSON veri.'
    ]);
    exit;
}

$cariId = isset($data['cariId']) ? (int)$data['cariId'] : 0;
$items  = isset($data['items'])  ? $data['items']       : [];

if ($cariId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Cari (tedarikçi) seçilmemiş.'
    ]);
    exit;
}
if (!is_array($items) || count($items) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Kaydedilecek ürün bulunamadı.'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1) purchases kaydı aç
    $stmt = $pdo->prepare("
        INSERT INTO purchases (cari_id, date)
        VALUES (:cari_id, NOW())
    ");
    $stmt->execute([
        ':cari_id' => $cariId
    ]);

    $purchaseId = (int)$pdo->lastInsertId();

    // Ürün bulma: barkoda göre, yoksa isme göre
    $stmtFindByBarcode = $pdo->prepare("SELECT id FROM products WHERE barcode = :barcode LIMIT 1");
    $stmtFindByName    = $pdo->prepare("SELECT id FROM products WHERE name = :name LIMIT 1");

    // purchase_items insert
    $stmtInsertItem = $pdo->prepare("
        INSERT INTO purchase_items
            (purchase_id, product_id, qty, price, kdv_oran, net_total, kdv_tutar, total)
        VALUES
            (:purchase_id, :product_id, :qty, :price, :kdv_oran, :net_total, :kdv_tutar, :total)
    ");

    // Stok güncelleme
    $stmtUpdateStock = $pdo->prepare("
        UPDATE products
        SET stock = stock + :qty
        WHERE id = :product_id
    ");

    // İstersen satış fiyatını güncellemek için:
    $stmtUpdateSalePrice = $pdo->prepare("
        UPDATE products
        SET price = :sale_price
        WHERE id = :product_id
    ");

    foreach ($items as $row) {
        // Frontend'den gelenler
        $barcode     = isset($row['barcode'])      ? trim($row['barcode'])      : '';
        $productName = isset($row['productName'])  ? trim($row['productName'])  : '';
        $qty         = isset($row['qty'])          ? (int)$row['qty']           : 0;
        $price       = isset($row['price'])        ? (float)$row['price']       : 0.0; // NET alış
        $salePrice   = isset($row['sale_price'])   ? (float)$row['sale_price']  : 0.0; // Satış
        $kdvOran     = isset($row['kdv_oran'])     ? (float)$row['kdv_oran']    : 0.0;

        if ($qty <= 0 || $price < 0) {
            throw new Exception("Ürün miktarı veya fiyatı geçersiz.");
        }

        // ÜRÜN BUL
        $productId = 0;

        if ($barcode !== '') {
            $stmtFindByBarcode->execute([':barcode' => $barcode]);
            $p = $stmtFindByBarcode->fetch(PDO::FETCH_ASSOC);
            if ($p) {
                $productId = (int)$p['id'];
            }
        }

        if ($productId === 0 && $productName !== '') {
            $stmtFindByName->execute([':name' => $productName]);
            $p = $stmtFindByName->fetch(PDO::FETCH_ASSOC);
            if ($p) {
                $productId = (int)$p['id'];
            }
        }

        if ($productId === 0) {
            // Burada istersen yeni ürün de oluşturabiliriz.
            // Şimdilik ürün yoksa hata verelim:
            throw new Exception("Stokta kayıtlı olmayan ürün: " . $productName . " (Barkod: " . $barcode . ")");
        }

        // KDV hesapları (backend'de tekrar hesaplıyoruz)
        $netTotal  = $qty * $price;                // KDV hariç toplam
        $kdvTutar  = $netTotal * ($kdvOran / 100); // KDV tutarı
        $total     = $netTotal + $kdvTutar;        // KDV dahil toplam

        // purchase_items'a ekle
        $stmtInsertItem->execute([
            ':purchase_id' => $purchaseId,
            ':product_id'  => $productId,
            ':qty'         => $qty,
            ':price'       => $price,
            ':kdv_oran'    => $kdvOran,
            ':net_total'   => $netTotal,
            ':kdv_tutar'   => $kdvTutar,
            ':total'       => $total
        ]);

        // stok artır
        $stmtUpdateStock->execute([
            ':qty'        => $qty,
            ':product_id' => $productId
        ]);

        // satış fiyatını güncelle (istersen kullan, istemezsen bu kısmı silebilirsin)
        if ($salePrice > 0) {
            $stmtUpdateSalePrice->execute([
                ':sale_price' => $salePrice,
                ':product_id' => $productId
            ]);
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Alış başarıyla kaydedildi.',
        'purchase_id' => $purchaseId
    ]);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Kayıt sırasında hata: ' . $e->getMessage()
    ]);
    exit;
}

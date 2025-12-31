<?php
// satis_fisi.php
require "config.php"; // $pdo

$saleId = isset($_GET['sale_id']) ? (int)$_GET['sale_id'] : 0;

if ($saleId <= 0) {
    die("Geçersiz satış numarası.");
}

// 1) Satış + cari bilgisi
$sqlHeader = "
    SELECT
        s.id AS sale_id,
        s.date AS sale_date,
        c.id AS cari_id,
        c.full_name AS cari_adi,
        c.company AS sirket_adi,
        c.tax_id AS vergi_no,
        c.tax_office AS vergi_dairesi,
        c.country AS ulke,
        c.city AS sehir,
        c.district AS ilce,
        c.address AS adres
    FROM sales s
    INNER JOIN cariler c ON c.id = s.cari_id
    WHERE s.id = :sale_id
    LIMIT 1
";
$stmt = $pdo->prepare($sqlHeader);
$stmt->execute([':sale_id' => $saleId]);
$header = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$header) {
    die("Satış bulunamadı.");
}

$cariId = (int)$header['cari_id'];

// 2) Satış satırları (KDV ile)
$sqlItems = "
    SELECT
        si.qty,
        si.price,
        si.net_total,
        si.kdv_oran,
        si.kdv_tutar,
        si.total,
        p.name    AS urun_adi,
        p.barcode AS barkod
    FROM sale_items si
    INNER JOIN products p ON p.id = si.product_id
    WHERE si.sale_id = :sale_id
    ORDER BY si.id ASC
";
$stmtItems = $pdo->prepare($sqlItems);
$stmtItems->execute([':sale_id' => $saleId]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// 3) Toplamlar
$saleTotal     = 0;
$saleNetTotal  = 0;
$saleKdvTotal  = 0;

foreach ($items as $it) {
    $saleTotal    += (float)$it['total'];
    $saleNetTotal += (float)$it['net_total'];
    $saleKdvTotal += (float)$it['kdv_tutar'];
}

// 4) Güncel borç = tüm satışlar – tahsilatlar
$stmtToplamSatis = $pdo->prepare("
    SELECT COALESCE(SUM(si.total), 0)
    FROM sales s
    INNER JOIN sale_items si ON si.sale_id = s.id
    WHERE s.cari_id = ?
");
$stmtToplamSatis->execute([$cariId]);
$toplamSatis = (float)$stmtToplamSatis->fetchColumn();

$stmtToplamTahsil = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM tahsilatlar
    WHERE cari_id = ?
");
$stmtToplamTahsil->execute([$cariId]);
$toplamTahsil = (float)$stmtToplamTahsil->fetchColumn();

$genelBorc = $toplamSatis - $toplamTahsil;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sipariş Fişi #<?php echo $saleId; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #ffffff;
        }
        .fis-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #000;
            padding: 15px 20px;
        }
        .fis-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .fis-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
        }
        .block {
            font-size: 13px;
            margin-bottom: 5px;
        }
        .block strong {
            min-width: 90px;
            display: inline-block;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #000;
            padding: 4px 5px;
            text-align: center;
        }
        th {
            background: #f5f5f5;
        }
        .totals {
            margin-top: 10px;
            font-size: 13px;
        }
        .totals-box {
            float: right;
            text-align: right;
        }
        .totals-box div { margin-bottom: 3px; }
        .print-btn { text-align: right; margin-top: 10px; }
        .print-btn button {
            padding: 6px 10px;
            font-size: 13px;
            border-radius: 5px;
            border: none;
            background: #28a745;
            color: #fff;
            cursor: pointer;
        }
        @media print {
            .print-btn { display: none; }
            body { margin: 0; padding: 0; }
            .fis-container { border: none; }
        }
    </style>
</head>
<body>
<div class="fis-container">
    <div class="fis-title">SİPARİŞ FİŞİ</div>

    <!-- HEADER DÜZENLENMİŞ: Cari Adı solda, Fiş No & Tarih sağda -->
    <div class="fis-header">
        <!-- SOLDA: Sadece CARİ ADI -->
        <div style="text-align:left;">
            <div class="block">
                <strong>Cari Adı:</strong>
                <?php echo htmlspecialchars($header['cari_adi']); ?>
            </div>
        </div>

        <!-- SAĞDA: Fiş No + Tarih -->
        <div style="text-align:right;">
            <div class="block">
                <strong>Fiş No:</strong>
                <?php echo $saleId; ?>
            </div>
            <div class="block">
                <strong>Tarih:</strong>
                <?php echo (new DateTime($header['sale_date']))->format('d.m.Y H:i'); ?>
            </div>
        </div>
    </div>

    <!-- CARİ DİĞER BİLGİLER -->
    <div class="block"><strong>Şirket:</strong> <?php echo htmlspecialchars($header['sirket_adi']); ?></div>
    <div class="block"><strong>Adres:</strong> <?php echo htmlspecialchars($header['adres']); ?></div>
    <div class="block"><strong>İl / İlçe:</strong> <?php echo htmlspecialchars($header['sehir']); ?> / <?php echo htmlspecialchars($header['ilce']); ?></div>
    <div class="block"><strong>Vergi D./No:</strong> <?php echo htmlspecialchars($header['vergi_dairesi']); ?> / <?php echo htmlspecialchars($header['vergi_no']); ?></div>

    <!-- ÜRÜN TABLOSU -->
    <table>
        <thead>
        <tr>
            <th>#</th>
            <th>Barkod</th>
            <th>Ürün Adı</th>
            <th>Miktar</th>
            <th>Birim Fiyat</th>
            <th>Net</th>
            <th>KDV %</th>
            <th>KDV Tutarı</th>
            <th>Toplam</th>
        </tr>
        </thead>
        <tbody>
        <?php $i=1; foreach ($items as $row): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo $row['barkod']; ?></td>
                <td style="text-align:left;"><?php echo $row['urun_adi']; ?></td>
                <td><?php echo $row['qty']; ?></td>
                <td><?php echo number_format($row['price'],2,',','.').' ₺'; ?></td>
                <td><?php echo number_format($row['net_total'],2,',','.').' ₺'; ?></td>
                <td><?php echo number_format($row['kdv_oran'],2,',','.').' %'; ?></td>
                <td><?php echo number_format($row['kdv_tutar'],2,',','.').' ₺'; ?></td>
                <td><?php echo number_format($row['total'],2,',','.').' ₺'; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <hr style="margin:10px 0;">

    <!-- TOPLAM ALANLARI -->
    <div class="totals">

        <!-- Sağdaki Net/KDV/Toplam -->
        <div class="totals-box">
            <div><strong>Bu Satış Net Toplamı:</strong>
                <?php echo number_format($saleNetTotal,2,',','.'); ?> ₺
            </div>
            <div><strong>Bu Satış KDV Toplamı:</strong>
                <?php echo number_format($saleKdvTotal,2,',','.'); ?> ₺
            </div>
            <div><strong>Bu Satış Toplamı (KDV Dahil):</strong>
                <?php echo number_format($saleTotal,2,',','.'); ?> ₺
            </div>
        </div>

        <!-- Soldaki Güncel Borç -->
        <div style="font-size:13px; text-align:left; margin-top:5px;">
            <strong>Güncel Borç:</strong>
            <?php echo number_format($genelBorc,2,',','.'); ?> ₺
        </div>

        <div style="clear:both;"></div>
    </div>

    <div class="print-btn">
        <button onclick="window.print()">Yazdır</button>
    </div>
</div>
</body>
</html>

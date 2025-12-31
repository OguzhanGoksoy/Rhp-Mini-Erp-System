<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Stok Uygulaması - Ana Menü</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #e9eef3;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        .container {
            width: 900px;
            background: #fff;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0;
        }

        .logout-btn {
            padding: 10px 18px;
            background: #c62828;
            color: #fff;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: 0.25s ease;
        }

        .logout-btn:hover {
            background: #b71c1c;
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
        }

        /* Bölüm başlıkları */
        .menu-section {
            margin-top: 25px;
        }

        .menu-section-title {
            font-size: 17px;
            font-weight: bold;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #455a64;
        }

        .menu-section-title span.bar {
            flex: 1;
            height: 1px;
            background: #d0d5db;
        }

        /* GRID */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }

        .menu-btn {
            padding: 25px 10px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 15px;
            color: #fff;
            text-decoration: none;
            text-align: center;
            transition: 0.25s ease;
            box-shadow: 0 3px 6px rgba(0,0,0,0.15);
        }

        .menu-btn span.icon {
            display: block;
            font-size: 32px;
            margin-bottom: 6px;
        }

        /* RENKLER */
        .btn-satis   { background: #1976d2; }
        .btn-alis    { background: #6d4c41; }
        .btn-tahsil  { background: #c62828; }
        .btn-tediye  { background: #00838f; } /* TEDİYE */

        .btn-urun    { background: #43a047; }
        .btn-cari    { background: #fb8c00; }

        .btn-rapor   { background: #455a64; }
        .btn-rapor2  { background: #5d6e75; }
        .btn-ekstre  { background: #8e24aa; }
        .btn-liste   { background: #00897b; }

        /* YENİ: SATIŞ RAPORU 2 / SİPARİŞ FİŞİ BUTONU */
        .btn-siparisfisi { background: #9c27b0; }

        .menu-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 14px rgba(0,0,0,0.25);
            opacity: 0.95;
        }
    </style>
</head>
<body>
<div class="container">

    <div class="header">
        <h1>📦 Stok Uygulaması</h1>
        <a class="logout-btn" href="logout.php">Çıkış Yap</a>
    </div>

    <!-- İŞLEMLER -->
    <div class="menu-section">
        <div class="menu-section-title">
            🔧 İşlemler <span class="bar"></span>
        </div>
        <div class="menu-grid">
            <a class="menu-btn btn-satis" href="satis.php">
                <span class="icon">🛒</span>
                Satış İşlemi
            </a>

            <a class="menu-btn btn-alis" href="alis.php">
                <span class="icon">📥</span>
                Alış İşlemi
            </a>

            <a class="menu-btn btn-tahsil" href="tahsilat.php">
                <span class="icon">💰</span>
                Tahsilat
            </a>

            <!-- TEDİYE BUTONU -->
            <a class="menu-btn btn-tediye" href="tediye.php">
                <span class="icon">💸</span>
                Tediye
            </a>
        </div>
    </div>

    <!-- TANIMLAR -->
    <div class="menu-section">
        <div class="menu-section-title">
            ⚙️ Tanımlar <span class="bar"></span>
        </div>
        <div class="menu-grid">
            <a class="menu-btn btn-urun" href="urunler.php">
                <span class="icon">📦</span>
                Ürün Yönetimi
            </a>

            <a class="menu-btn btn-cari" href="cariler.php">
                <span class="icon">👥</span>
                Cari Yönetimi
            </a>
        </div>
    </div>

    <!-- RAPORLAR -->
    <div class="menu-section">
        <div class="menu-section-title">
            📊 Raporlar <span class="bar"></span>
        </div>
        <div class="menu-grid">
            <a class="menu-btn btn-rapor" href="satis_rapor_sayfa.php">
                <span class="icon">📈</span>
                Satış Raporu
            </a>

            <a class="menu-btn btn-rapor2" href="alis_rapor_sayfa.php">
                <span class="icon">📉</span>
                Alış Raporu
            </a>

            <a class="menu-btn btn-ekstre" href="cari_ekstre.php">
                <span class="icon">🧾</span>
                Cari Ekstre
            </a>

            <a class="menu-btn btn-liste" href="urunekranlistele.php">
                <span class="icon">📋</span>
                Ürün Listesi
            </a>

            <!-- YENİ: SATIŞ RAPORU 2 / SİPARİŞ FİŞİ -->
            <a class="menu-btn btn-siparisfisi" href="satis_rapor2.php">
                <span class="icon">🧾</span>
                Sipariş Fişi 
            </a>
        </div>
    </div>

</div>
</body>
</html>

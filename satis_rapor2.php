<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

require "config.php";

// Arama için bütün cariler
$cariListStmt = $pdo->query("SELECT id, name FROM cariler ORDER BY name ASC");
$allCariler = $cariListStmt->fetchAll(PDO::FETCH_ASSOC);

// Filtreler
$cariId    = isset($_GET['cari_id']) ? (int)$_GET['cari_id'] : 0;
$startDate = $_GET['start'] ?? "";
$endDate   = $_GET['end'] ?? "";

// Sorgu
$sql = "
    SELECT 
        s.id AS sale_id,
        s.date AS sale_date,
        c.name AS cari_kodu,
        c.full_name AS cari_adi,
        c.company AS sirket_adi,
        SUM(si.total) AS sale_total
    FROM sales s
    INNER JOIN cariler c ON c.id = s.cari_id
    INNER JOIN sale_items si ON si.sale_id = s.id
    WHERE 1=1
";
$params = [];

if ($cariId > 0) {
    $sql .= " AND c.id = :cari";
    $params[':cari'] = $cariId;
}
if ($startDate !== "") {
    $sql .= " AND DATE(s.date) >= :sd";
    $params[':sd'] = $startDate;
}
if ($endDate !== "") {
    $sql .= " AND DATE(s.date) <= :ed";
    $params[':ed'] = $endDate;
}

$sql .= "
    GROUP BY s.id
    ORDER BY s.date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Satış Raporu</title>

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
        padding: 25px 30px;
        border-radius: 14px;
        box-shadow: 0 0 20px rgba(0,0,0,0.1);
    }
    .section-title {
        font-size: 17px;
        font-weight: bold;
        margin-bottom: 15px;
        color: #455a64;
    }

    .filter-row {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        min-width: 180px;
        position: relative;
    }
    label {
        margin-bottom: 4px;
        font-size: 13px;
        font-weight: bold;
    }
    input[type="text"], input[type="date"] {
        padding: 7px;
        border-radius: 6px;
        border: 1px solid #bbb;
        font-size: 13px;
    }

    /* AÇILIR LİSTE */
    .dropdown {
        position: absolute;
        top: 52px;
        left: 0;
        right: 0;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 0 0 6px 6px;
        max-height: 180px;
        overflow-y: auto;
        display: none;
        z-index: 20;
    }
    .drop-item {
        padding: 6px;
        cursor: pointer;
        font-size: 13px;
        border-bottom: 1px solid #f0f0f0;
    }
    .drop-item:hover {
        background: #eef2f3;
    }

    /* BUTONLAR */
    .btn {
        padding: 8px 14px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 13px;
        font-weight: bold;
        color: #fff;
        white-space: nowrap;
    }
    .btn-filter { background: #1976d2; }
    .btn-clear  { background: #6c757d; }
    .btn-menu   { background: #455a64; }
    .btn-exit   { background: #c62828; }
    .btn-print  { background: #43a047; }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    th, td {
        border: 1px solid #ddd;
        padding: 6px;
        text-align: center;
    }
    th { background: #f5f5f5; }
</style>

</head>
<body>
<div class="container">

    <div class="section-title">Satış Raporu / Sipariş Fişi</div>

    <!-- FORM -->
    <form method="get" id="filterForm">
        <input type="hidden" id="cari_id_real" name="cari_id" value="<?= $cariId ?>">

        <div class="filter-row">

            <!-- CARI TEXT BOX -->
            <div class="form-group">
                <label>Cari Arama</label>
                <input type="text" id="cariSearch"
                       placeholder="Cari adı yazın..."
                       autocomplete="off">

                <div id="cariDropdown" class="dropdown"></div>
            </div>

            <div class="form-group">
                <label>Başlangıç</label>
                <input type="date" name="start" value="<?= htmlspecialchars($startDate) ?>">
            </div>

            <div class="form-group">
                <label>Bitiş</label>
                <input type="date" name="end" value="<?= htmlspecialchars($endDate) ?>">
            </div>

            <!-- BUTONLAR -->
            <button type="submit" class="btn btn-filter">Filtrele</button>
            <a href="satis_rapor2.php" class="btn btn-clear" style="text-decoration:none;">Temizle</a>
            <a href="anamenu.php" class="btn btn-menu" style="text-decoration:none;">Ana Menü</a>
            
        </div>

    </form>

    <!-- TABLO -->
    <table>
        <thead>
        <tr>
            <th>No</th>
            <th>Tarih</th>
            <th>Cari</th>
            <th>Adı</th>
            <th>Şirket</th>
            <th>Toplam</th>
            <th>Fiş</th>
        </tr>
        </thead>

        <tbody>
        <?php if (!$sales): ?>
            <tr><td colspan="7">Kayıt bulunamadı.</td></tr>
        <?php else: ?>
            <?php foreach ($sales as $s): ?>
                <tr>
                    <td><?= $s["sale_id"] ?></td>
                    <td><?= (new DateTime($s["sale_date"]))->format("d.m.Y H:i") ?></td>
                    <td><?= htmlspecialchars($s["cari_kodu"]) ?></td>
                    <td><?= htmlspecialchars($s["cari_adi"]) ?></td>
                    <td><?= htmlspecialchars($s["sirket_adi"]) ?></td>
                    <td><?= number_format($s["sale_total"], 2, ',', '.') ?> ₺</td>
                    <td>
                        <a class="btn btn-print"
                        href="satis_fisi.php?sale_id=<?= $s['sale_id'] ?>" target="_blank">Yazdır</a>
                    </td>
                </tr>
            <?php endforeach ?>
        <?php endif ?>
        </tbody>
    </table>

</div>

<!-- JAVASCRIPT: cari arama -->
<script>
const cariler = <?= json_encode($allCariler) ?>;
const input = document.getElementById("cariSearch");
const dropdown = document.getElementById("cariDropdown");
const hiddenInput = document.getElementById("cari_id_real");

// VARSA daha önce seçilen cari adı kutuya yazılır
<?php if ($cariId > 0): ?>
    <?php
        $name = "";
        foreach ($allCariler as $c) if ($c['id'] == $cariId) $name = $c['name'];
    ?>
    input.value = "<?= htmlspecialchars($name) ?>";
<?php endif; ?>

input.addEventListener("input", function () {
    const term = this.value.toLowerCase().trim();
    dropdown.innerHTML = "";

    if (term.length === 0) {
        dropdown.style.display = "none";
        hiddenInput.value = "0";
        return;
    }

    const filtered = cariler.filter(c => c.name.toLowerCase().startsWith(term));

    if (filtered.length === 0) {
        dropdown.style.display = "none";
        return;
    }

    filtered.forEach(c => {
        const div = document.createElement("div");
        div.className = "drop-item";
        div.textContent = c.name;
        div.onclick = () => {
            input.value = c.name;
            hiddenInput.value = c.id;
            dropdown.style.display = "none";
        };
        dropdown.appendChild(div);
    });

    dropdown.style.display = "block";
});

// Tıklayınca dropdown kapansın
document.addEventListener("click", (e) => {
    if (!input.contains(e.target))
        dropdown.style.display = "none";
});
</script>

</body>
</html>

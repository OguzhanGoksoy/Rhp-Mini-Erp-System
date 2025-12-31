<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Alış Raporu</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f0f0;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }
        .container {
            width: 1100px;
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .filter-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .filter-row .form-group {
            flex: 1;
            min-width: 200px;
            position: relative; /* dropdown için önemli */
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: center;
            font-size: 13px;
        }
        th { background: #f5f5f5; font-weight: bold; }
        .no-data { text-align: center; margin-top: 10px; color:#666; }

        /* Cari arama dropdown */
        .dropdown-results {
            position:absolute;
            top:100%;
            left:0;
            right:0;
            background:#fff;
            border:1px solid #ccc;
            border-radius:0 0 8px 8px;
            max-height:200px;
            overflow-y:auto;
            z-index:100;
            display:none;
        }
        .dropdown-item {
            padding: 6px 8px;
            cursor: pointer;
            font-size: 14px;
        }
        .dropdown-item:hover {
            background:#f0f0f0;
        }
        .dropdown-empty {
            padding: 6px 8px;
            color:#999;
            font-size: 13px;
        }

        /* Butonlar */
        .save-btn, .back-btn {
            padding: 10px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 15px;
            margin-top: 10px;
            transition: 0.2s;
            color: #fff;
        }
        .save-btn { background: #4CAF50; }
        .back-btn { background: #777; font-size: 14px; }
        .save-btn:hover, .back-btn:hover { opacity: 0.9; }

        /* Input'lar */
        .form-group { margin-bottom: 10px; }
        label {
            display: block;
            margin-bottom: 4px;
            font-size: 14px;
            font-weight: bold;
        }
        input[type="date"],
        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Alış Raporu</h1>

    <div class="filter-row">
        <div class="form-group">
            <label for="raporCariSearch">Cari</label>
            <input type="hidden" id="raporCariId">
            <input type="text" id="raporCariSearch"
                   placeholder="Cari adı yazmaya başlayın...">
            <div id="raporCariResults" class="dropdown-results"></div>
        </div>

        <div class="form-group">
            <label for="raporStart">Başlangıç Tarihi</label>
            <input type="date" id="raporStart">
        </div>

        <div class="form-group">
            <label for="raporEnd">Bitiş Tarihi</label>
            <input type="date" id="raporEnd">
        </div>
    </div>

    <div class="filter-actions">
        <button class="save-btn" onclick="applyPurchaseFilter()">Filtrele</button>
        <button class="save-btn" style="background:#2e7d32" onclick="downloadPurchaseCSV()">Excel'e Aktar (CSV)</button>
        <!-- ANA MENÜ BUTONU BURAYA ALINDI -->
        <button class="back-btn" onclick="window.location.href='anamenu.php'">Ana Menüye Dön</button>
    </div>

    <table>
        <thead>
        <tr>
            <th>Tarih</th>
            <th>Cari</th>
            <th>Ürün</th>
            <th>Barkod</th>
            <th>Miktar</th>
            <th>Birim Fiyat</th>
            <th>Net Tutar</th>
            <th>KDV Oran</th>
            <th>KDV Tutar</th>
            <th>Toplam</th>
            <th>İşlem</th>
        </tr>
        </thead>
        <tbody id="purchaseTableBody"></tbody>
    </table>

    <div id="purchaseNoDataMessage" class="no-data" style="display:none;">
        Seçilen kriterlere göre alış bulunamadı.
    </div>

    <!-- Düzenleme Modalı -->
    <div id="editModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5);
                               align-items:center; justify-content:center; z-index:9999;">
        <div style="background:#fff; padding:20px; border-radius:8px; width:350px;
                    box-shadow:0 2px 10px rgba(0,0,0,0.3);">
            <h3>Alış Satırı Düzenle</h3>

            <input type="hidden" id="editItemId">

            <label for="editDate">Tarih</label>
            <input type="date" id="editDate"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <label for="editQty">Miktar</label>
            <input type="number" id="editQty" step="1" min="0"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <label for="editPrice">Birim Fiyat</label>
            <input type="number" id="editPrice" step="0.01" min="0"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <!-- KDV ORANI ALANI EKLENDİ -->
            <label for="editKdv">KDV Oranı (%)</label>
            <input type="number" id="editKdv" step="0.01" min="0"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <div style="text-align:right; margin-top:10px;">
                <button type="button" onclick="closeEditModal()"
                        style="background:#999; color:#fff; border:none; padding:6px 12px; border-radius:4px; margin-right:6px;">
                    Vazgeç
                </button>
                <button type="button" onclick="savePurchaseEdit()"
                        style="background:#2e7d32; color:#fff; border:none; padding:6px 12px; border-radius:4px;">
                    Kaydet
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const API_BASE = "";

    async function apiPost(endpoint, bodyObj) {
        const res = await fetch(API_BASE + endpoint, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(bodyObj || {})
        });
        const data = await res.json();
        if (!res.ok || data.success === false) {
            throw new Error(data.message || "Sunucu hatası");
        }
        return data;
    }

    async function apiGet(endpoint) {
        const res = await fetch(API_BASE + endpoint);
        const data = await res.json();
        if (!res.ok) throw new Error("Sunucu hatası");
        return data;
    }

    let currentPurchaseFilter = [];
    let allCariler = [];
    let hideCariTimeout = null;

    // ---- Cari Listesini Çek ----
    async function loadAllCariler() {
        try {
            const data = await apiGet("cari_liste.php");
            allCariler = Array.isArray(data) ? data : [];
        } catch (e) {
            console.error("Cari listesi alınamadı:", e);
            allCariler = [];
        }
    }

    // ---- Cari Arama Dropdown Filtresi ----
    function filterCariList() {
        const searchVal = document.getElementById("raporCariSearch").value.trim().toLowerCase();
        const resultsDiv = document.getElementById("raporCariResults");

        if (!searchVal) {
            resultsDiv.style.display = "none";
            resultsDiv.innerHTML = "";
            return;
        }

        const list = allCariler.filter(c =>
            (c.name || "").toLowerCase().includes(searchVal)
        );

        resultsDiv.innerHTML = "";
        if (list.length === 0) {
            const div = document.createElement("div");
            div.className = "dropdown-empty";
            div.textContent = "Sonuç bulunamadı";
            resultsDiv.appendChild(div);
            resultsDiv.style.display = "block";
            return;
        }

        list.forEach(c => {
            const div = document.createElement("div");
            div.className = "dropdown-item";
            div.textContent = c.name;
            div.onclick = () => {
                document.getElementById("raporCariSearch").value = c.name;
                document.getElementById("raporCariId").value = c.id;
                resultsDiv.style.display = "none";
            };
            resultsDiv.appendChild(div);
        });

        resultsDiv.style.display = "block";
    }

    // ---- Filtre Uygula ----
    async function applyPurchaseFilter() {
        const cariIdVal = document.getElementById("raporCariId").value;
        const startVal  = document.getElementById("raporStart").value;
        const endVal    = document.getElementById("raporEnd").value;

        try {
            const rows = await apiPost("alis_rapor_api.php", {
                cariId: cariIdVal || "",
                startDate: startVal || "",
                endDate: endVal || ""
            });
            currentPurchaseFilter = rows;
            renderPurchaseTable();
        } catch (e) {
            alert("Alış raporu alınamadı: " + e.message);
        }
    }

    function renderPurchaseTable() {
        const tbody = document.getElementById("purchaseTableBody");
        const noData = document.getElementById("purchaseNoDataMessage");
        tbody.innerHTML = "";

        if (!currentPurchaseFilter || currentPurchaseFilter.length === 0) {
            noData.style.display = "block";
            return;
        }
        noData.style.display = "none";

        currentPurchaseFilter.forEach(s => {
            const tr = document.createElement("tr");
            const dateObj = new Date(s.date);
            const dateStr = isNaN(dateObj.getTime())
                ? s.date
                : dateObj.toLocaleString("tr-TR");

            const qty      = Number(s.qty)        || 0;
            const price    = Number(s.price)      || 0;
            const kdvOran  = Number(s.kdv_oran)   || 0;
            const netTotal = Number(s.net_total)  || 0;
            const kdvTutar = Number(s.kdv_tutar)  || 0;

            // Toplam = net + kdv (KDV dahil)
            const total = netTotal + kdvTutar;

            tr.innerHTML = `
                <td>${dateStr}</td>
                <td>${s.cariName}</td>
                <td>${s.productName}</td>
                <td>${s.barcode}</td>
                <td>${qty}</td>
                <td>${price.toFixed(2)}</td>
                <td>${netTotal.toFixed(2)}</td>
                <td>${kdvOran.toFixed(2)}</td>
                <td>${kdvTutar.toFixed(2)}</td>
                <td>${total.toFixed(2)}</td>
                <td>
                    <button onclick="editPurchase(${s.itemId})"
                            style="background:#f9a825;color:#fff;border:none;border-radius:6px;padding:4px 8px;margin-right:4px;">
                        Düzenle
                    </button>
                    <button onclick="deletePurchase(${s.itemId})"
                            style="background:#d32f2f;color:#fff;border:none;border-radius:6px;padding:4px 8px;">
                        Sil
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    function openEditModal() {
        const modal = document.getElementById("editModal");
        if (modal) modal.style.display = "flex";
    }

    function closeEditModal() {
        const modal = document.getElementById("editModal");
        if (modal) modal.style.display = "none";
    }

    function editPurchase(itemId) {
        const row = currentPurchaseFilter.find(s => s.itemId == itemId);
        if (!row) {
            alert("Kayıt bulunamadı.");
            return;
        }

        document.getElementById("editItemId").value = row.itemId;

        const d = new Date(row.date);
        if (!isNaN(d.getTime())) {
            document.getElementById("editDate").value = d.toISOString().slice(0, 10);
        } else {
            document.getElementById("editDate").value = "";
        }

        document.getElementById("editQty").value  = row.qty;
        document.getElementById("editPrice").value = row.price;
        document.getElementById("editKdv").value   = row.kdv_oran ?? 0;

        openEditModal();
    }

    async function savePurchaseEdit() {
        const itemId = parseInt(document.getElementById("editItemId").value || "0", 10);
        const date   = document.getElementById("editDate").value;
        const qty    = parseFloat(document.getElementById("editQty").value || "0");
        const price  = parseFloat(document.getElementById("editPrice").value || "0");
        const kdvOran = parseFloat(document.getElementById("editKdv").value || "0");

        if (!itemId || !date || qty <= 0 || price < 0 || kdvOran < 0) {
            alert("Tarih, miktar, fiyat ve KDV oranını kontrol edin.");
            return;
        }

        try {
            const res = await apiPost("alis_duzenle.php", {
                itemId,
                date,
                qty,
                price,
                kdvOran
            });

            alert(res.message || "Güncellendi.");

            if (res.success) {
                const row = currentPurchaseFilter.find(s => s.itemId == itemId);
                if (row) {
                    row.date     = date + " 00:00:00";
                    row.qty      = qty;
                    row.price    = price;
                    row.kdv_oran = kdvOran;

                    // Frontend'de de net_total, kdv_tutar ve total'i yeniden hesaplayalım
                    const newTotal = qty * price; // KDV dahil satır toplamı varsayımı
                    let netTotal, kdvTutar;
                    if (kdvOran > 0) {
                        netTotal = newTotal / (1 + kdvOran / 100);
                        kdvTutar = newTotal - netTotal;
                    } else {
                        netTotal = newTotal;
                        kdvTutar = 0;
                    }
                    row.net_total = netTotal;
                    row.kdv_tutar = kdvTutar;
                    row.total     = newTotal;
                }
                renderPurchaseTable();
                closeEditModal();
            }
        } catch (e) {
            alert("Güncellenemedi: " + e.message);
        }
    }

    // ---- Alış Satırı Sil ----
    async function deletePurchase(itemId) {
        if (!confirm("Bu alış kaydını silmek istiyor musunuz?")) return;

        try {
            await apiPost("alis_sil.php", { id: itemId });
            currentPurchaseFilter = currentPurchaseFilter.filter(s => s.itemId != itemId);
            renderPurchaseTable();
        } catch (e) {
            alert("Silinemedi: " + e.message);
        }
    }

    // ---- Excel (CSV) Aktarma ----
    function downloadPurchaseCSV() {
        if (!currentPurchaseFilter || currentPurchaseFilter.length === 0) {
            alert("Rapor boş, önce filtreleyin.");
            return;
        }

        const header = [
            "Tarih",
            "Cari",
            "Ürün",
            "Barkod",
            "Miktar",
            "Birim_Fiyat",
            "Net_Tutar",
            "KDV_Oran",
            "KDV_Tutar",
            "Toplam"
        ];

        const rows = [header];

        currentPurchaseFilter.forEach(s => {
            const dateObj = new Date(s.date);
            const dateStr = isNaN(dateObj.getTime())
                ? s.date
                : dateObj.toLocaleString("tr-TR");

            const qty      = Number(s.qty)       || 0;
            const price    = Number(s.price)     || 0;
            const kdvOran  = Number(s.kdv_oran)  || 0;
            const netTotal = Number(s.net_total) || 0;
            const kdvTutar = Number(s.kdv_tutar) || 0;
            const total    = netTotal + kdvTutar;

            rows.push([
                dateStr,
                s.cariName || "",
                s.productName || "",
                s.barcode || "",
                qty,
                price.toFixed(2),
                netTotal.toFixed(2),
                kdvOran.toFixed(2),
                kdvTutar.toFixed(2),
                total.toFixed(2)
            ]);
        });

        const csvContent = "\uFEFF" + rows
            .map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(";"))
            .join("\n");

        const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
        const url  = URL.createObjectURL(blob);

        const a = document.createElement("a");
        a.href = url;
        a.download = "alis_raporu.csv";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);

        URL.revokeObjectURL(url);
    }

    // ---- Sayfa Yüklenince ----
    window.onload = async function() {
        await loadAllCariler();

        const cariSearch  = document.getElementById("raporCariSearch");
        const cariResults = document.getElementById("raporCariResults");

        cariSearch.addEventListener("input", filterCariList);
        cariSearch.addEventListener("focus", () => {
            if (cariSearch.value.trim() !== "") filterCariList();
        });
        cariSearch.addEventListener("blur", () => {
            hideCariTimeout = setTimeout(() => {
                cariResults.style.display = "none";
            }, 200);
        });
        cariResults.addEventListener("mousedown", () => {
            if (hideCariTimeout) clearTimeout(hideCariTimeout);
        });
    };
</script>
</body>
</html>

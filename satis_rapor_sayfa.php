<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Satış Raporu</title>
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
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        h2 { text-align: center; margin-top: 0; }
        .form-group {
            margin-bottom: 10px;
            position: relative; /* dropdown için önemli */
        }
        label {
            display: block;
            margin-bottom: 4px;
            font-size: 14px;
            font-weight: bold;
        }
        input[type="date"],
        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }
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
        .filter-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .filter-row .form-group {
            flex: 1;
            min-width: 200px;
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

        /* Cari arama dropdown'u */
        .dropdown-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 0 0 8px 8px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 100;
            display: none;
        }
        .dropdown-item {
            padding: 6px 8px;
            cursor: pointer;
            font-size: 13px;
        }
        .dropdown-item:hover {
            background: #eee;
        }
        .dropdown-empty {
            padding: 6px 8px;
            font-size: 12px;
            color: #777;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Satış Raporu</h2>

    <div class="filter-row">
        <div class="form-group">
            <label for="raporCariSearch">Cari</label>
            <input type="text" id="raporCariSearch" placeholder="Cari ismi yazmaya başlayın...">
            <div id="raporCariResults" class="dropdown-results"></div>
            <input type="hidden" id="raporCariId">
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
        <button class="save-btn" onclick="applySalesFilter()">Filtrele</button>
        <button class="save-btn" style="background:#2e7d32" onclick="downloadSalesCSV()">Excel'e Aktar (CSV)</button>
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
            <th>Satış Fiyat</th>
            <th>Alış Fiyat</th>
            <th>Net Tutar</th>
            <th>KDV Oran</th>
            <th>KDV Tutar</th>
            <th>Toplam</th>
            <th>Kâr</th>
            <th>Kâr %</th>
            <th>İşlem</th>
        </tr>
        </thead>

        <tbody id="salesTableBody"></tbody>

        <tfoot>
        <tr>
            <td colspan="10" style="text-align:right;font-weight:bold;">
                Filtreye Göre Toplam
            </td>
            <td id="totalSalesCell"></td>       <!-- Toplam satış (KDV dahil) -->
            <td id="totalProfitCell"></td>      <!-- Toplam kâr -->
            <td id="avgProfitPercentCell"></td> <!-- Ortalama kâr % -->
            <td></td>
        </tr>
        </tfoot>
    </table>

    <div id="salesNoDataMessage" class="no-data" style="display:none;">
        Seçilen kriterlere göre satış bulunamadı.
    </div>

    <!-- Düzenleme Modalı -->
    <div id="editModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5);
                               align-items:center; justify-content:center; z-index:9999;">
        <div style="background:#fff; padding:20px; border-radius:8px; width:350px;
                    box-shadow:0 2px 10px rgba(0,0,0,0.3);">
            <h3>Satış Satırı Düzenle</h3>

            <input type="hidden" id="editItemId">

            <label for="editDate">Tarih</label>
            <input type="date" id="editDate"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <label for="editQty">Miktar</label>
            <input type="number" id="editQty" step="1" min="0"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <label for="editPrice">Satış Fiyatı</label>
            <input type="number" id="editPrice" step="0.01" min="0"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <!-- KDV Oranı alanı -->
            <label for="editKdv">KDV Oranı (%)</label>
            <input type="number" id="editKdv" step="0.01" min="0"
                   style="width:100%; padding:6px; margin:4px 0 10px; box-sizing:border-box;">

            <div style="text-align:right; margin-top:10px;">
                <button type="button" onclick="closeEditModal()"
                        style="background:#999; color:#fff; border:none; padding:6px 12px; border-radius:4px; margin-right:6px;">
                    Vazgeç
                </button>
                <button type="button" onclick="saveSaleEdit()"
                        style="background:#2e7d32; color:#fff; border:none; padding:6px 12px; border-radius:4px;">
                    Kaydet
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const API_BASE = ""; // Gerekirse /api/ ekleyebilirsin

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

    let currentSalesFilter = [];
    let allCariler = [];
    let hideCariTimeout = null;

    // ---- CARİ LİSTESİ YÜKLE ----
    async function loadCariFilterOptions() {
        try {
            allCariler = await apiGet("cari_liste.php"); // [{id, name, ...}]
            if (!Array.isArray(allCariler)) allCariler = [];
        } catch (e) {
            console.error("Cariler alınamadı:", e);
            allCariler = [];
        }
    }

    function showCariDropdown(list) {
        const resultsDiv = document.getElementById("raporCariResults");
        resultsDiv.innerHTML = "";

        if (!list || list.length === 0) {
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

    function filterCariList() {
        const term = (document.getElementById("raporCariSearch").value || "")
            .toLowerCase()
            .trim();
        const resultsDiv = document.getElementById("raporCariResults");

        // Cari id'yi sıfırla
        document.getElementById("raporCariId").value = "";

        if (!term) {
            resultsDiv.style.display = "none";
            resultsDiv.innerHTML = "";
            return;
        }

        const filtered = allCariler.filter(c =>
            (c.name || "").toLowerCase().includes(term)
        );

        showCariDropdown(filtered);
    }

    // ---- Filtrele ----
    async function applySalesFilter() {
        const cariIdVal = document.getElementById("raporCariId").value;
        const startVal  = document.getElementById("raporStart").value;
        const endVal    = document.getElementById("raporEnd").value;

        try {
            const rows = await apiPost("satis_rapor.php", {
                cariId: cariIdVal || "",
                startDate: startVal || "",
                endDate: endVal || ""
            });
            currentSalesFilter = rows;
            renderSalesTable();
        } catch (e) {
            alert("Satış raporu alınamadı: " + e.message);
        }
    }

    // ---- Tablo Oluştur + KÂR / KDV HESAP ----
    function renderSalesTable() {
        const tbody = document.getElementById("salesTableBody");
        const noData = document.getElementById("salesNoDataMessage");
        tbody.innerHTML = "";

        let toplamSatis = 0; // KDV DAHİL toplam
        let toplamKar = 0;

        const totalSalesCell = document.getElementById("totalSalesCell");
        const totalProfitCell = document.getElementById("totalProfitCell");
        const avgProfitPercentCell = document.getElementById("avgProfitPercentCell");

        if (!currentSalesFilter || currentSalesFilter.length === 0) {
            noData.style.display = "block";
            if (totalSalesCell) totalSalesCell.textContent = "";
            if (totalProfitCell) totalProfitCell.textContent = "";
            if (avgProfitPercentCell) avgProfitPercentCell.textContent = "";
            return;
        }
        noData.style.display = "none";

        currentSalesFilter.forEach(s => {
            const tr = document.createElement("tr");
            const dateStr = new Date(s.date).toLocaleString("tr-TR");

            const qty       = Number(s.qty)        || 0;
            const price     = Number(s.price)      || 0;  // satış birim fiyatı (KDV dahil)
            const alisFiyat = Number(s.alisFiyat)  || 0;

            const kdvOran   = Number(s.kdv_oran)   || 0;
            const netTotal  = Number(s.net_total)  || 0;
            const kdvTutar  = Number(s.kdv_tutar)  || 0;

            // Toplam (KDV dahil) = net + KDV
            const satirSatisToplam = netTotal + kdvTutar;

            const karTutar = (price - alisFiyat) * qty;
            const karYuzde = price
                ? ((price - alisFiyat) / price) * 100
                : 0;

            const karYuzdeDisplay = karTutar < 0
                ? "-"
                : karYuzde.toFixed(2) + " %";

            toplamSatis += satirSatisToplam;
            toplamKar   += karTutar;

            tr.innerHTML = `
                <td>${dateStr}</td>
                <td>${s.cariName}</td>
                <td>${s.productName}</td>
                <td>${s.barcode}</td>
                <td>${qty}</td>
                <td>${price.toFixed(2)}</td>
                <td>${alisFiyat.toFixed(2)}</td>
                <td>${netTotal.toFixed(2)}</td>
                <td>${kdvOran.toFixed(2)}</td>
                <td>${kdvTutar.toFixed(2)}</td>
                <td>${satirSatisToplam.toFixed(2)}</td>
                <td>${karTutar.toFixed(2)}</td>
                <td>${karYuzdeDisplay}</td>
                <td>
                    <button onclick="editSale(${s.itemId})"
                            style="background:#f9a825;color:#fff;border:none;border-radius:6px;padding:4px 8px;margin-right:4px;">
                        Düzenle
                    </button>
                    <button onclick="deleteSale(${s.itemId})"
                            style="background:red;color:#fff;border:none;border-radius:6px;padding:4px 8px;">
                        Sil
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        if (totalSalesCell)
            totalSalesCell.textContent = toplamSatis.toFixed(2);
        if (totalProfitCell)
            totalProfitCell.textContent = toplamKar.toFixed(2);
        if (avgProfitPercentCell) {
            const ortKarYuzde = toplamSatis
                ? (toplamKar / toplamSatis) * 100
                : 0;
            avgProfitPercentCell.textContent = toplamKar < 0
                ? "-"
                : ortKarYuzde.toFixed(2) + " %";
        }
    }

    function openEditModal() {
        const modal = document.getElementById("editModal");
        if (modal) modal.style.display = "flex";
    }

    function closeEditModal() {
        const modal = document.getElementById("editModal");
        if (modal) modal.style.display = "none";
    }

    function editSale(itemId) {
        const row = currentSalesFilter.find(s => s.itemId == itemId);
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

        document.getElementById("editQty").value   = row.qty;
        document.getElementById("editPrice").value = row.price;
        document.getElementById("editKdv").value   = row.kdv_oran ?? 0;

        openEditModal();
    }

    async function saveSaleEdit() {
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
            const res = await apiPost("satis_duzenle.php", {
                itemId,
                date,
                qty,
                price,
                kdvOran
            });

            alert(res.message || "Güncellendi.");

            if (res.success) {
                const row = currentSalesFilter.find(s => s.itemId == itemId);
                if (row) {
                    row.date     = date + " 00:00:00";
                    row.qty      = qty;
                    row.price    = price;
                    row.kdv_oran = kdvOran;

                    // Frontend'de net_total, kdv_tutar, total yeniden hesapla
                    const newTotal = qty * price; // KDV dahil satır toplamı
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
                renderSalesTable();
                closeEditModal();
            }
        } catch (e) {
            alert("Güncellenemedi: " + e.message);
        }
    }

    // ---- Satır Sil ----
    async function deleteSale(itemId) {
        if (!confirm("Bu satışı silmek istiyor musunuz?")) return;

        try {
            await apiPost("satis_sil.php", { id: itemId });
            currentSalesFilter = currentSalesFilter.filter(s => s.itemId != itemId);
            renderSalesTable();
        } catch (e) {
            alert("Silinemedi: " + e.message);
        }
    }

    // ---- Excel'e Aktar (CSV) + KÂR BİLGİLERİ ----
    function downloadSalesCSV() {
        if (!currentSalesFilter || currentSalesFilter.length === 0) {
            alert("Dışa aktarılacak satış bulunamadı.");
            return;
        }

        const header = [
            "Tarih",
            "Cari",
            "Ürün",
            "Barkod",
            "Miktar",
            "Birim_Fiyat",
            "Alis_Fiyat",
            "Net_Tutar",
            "KDV_Oran",
            "KDV_Tutar",
            "Toplam",
            "Kar_Tutar",
            "Kar_Yuzde"
        ];

        const rows = currentSalesFilter.map(s => {
            const qty      = Number(s.qty)        || 0;
            const price    = Number(s.price)      || 0;
            const alisFiyat= Number(s.alisFiyat)  || 0;
            const kdvOran  = Number(s.kdv_oran)   || 0;
            const netTotal = Number(s.net_total)  || 0;
            const kdvTutar = Number(s.kdv_tutar)  || 0;
            const total    = netTotal + kdvTutar;

            const karTutar = (price - alisFiyat) * qty;
            const karYuzde = price
                ? ((price - alisFiyat) / price) * 100
                : 0;

            const karYuzdeDisplay = karTutar < 0
                ? "-"
                : karYuzde.toFixed(2);

            return [
                new Date(s.date).toLocaleString("tr-TR"),
                s.cariName || "",
                s.productName || "",
                s.barcode || "",
                qty,
                price.toFixed(2),
                alisFiyat.toFixed(2),
                netTotal.toFixed(2),
                kdvOran.toFixed(2),
                kdvTutar.toFixed(2),
                total.toFixed(2),
                karTutar.toFixed(2),
                karYuzdeDisplay
            ];
        });

        const allRows = [header, ...rows];

        const csvContent = "\uFEFF" +
            allRows
                .map(r => r
                    .map(v => `"${String(v).replace(/"/g, '""')}"`)
                    .join(";")
                )
                .join("\n");

        const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = "satis_raporu.csv";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    window.onload = async () => {
        await loadCariFilterOptions();

        const cariSearch = document.getElementById("raporCariSearch");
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

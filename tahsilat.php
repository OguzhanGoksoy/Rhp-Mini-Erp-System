<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Tahsilat İşlemleri</title>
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
            position: relative; /* cari dropdown için önemli */
        }
        label {
            display: block;
            margin-bottom: 4px;
            font-size: 14px;
            font-weight: bold;
        }
        input[type="date"], input[type="number"], input[type="text"], select {
            width: 100%;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }
        input[readonly] {
            background: #f5f5f5;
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

        .section-title {
            margin-top: 15px;
            font-size: 15px;
            font-weight: bold;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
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

        .btn-row {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        /* Cari otomatik tamamlama dropdown'u */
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
            background:#eee;
        }
        .dropdown-empty {
            padding: 6px 8px;
            font-size: 12px;
            color:#777;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Tahsilat İşlemleri</h2>

    <!-- CARİ ve BORÇ BİLGİSİ -->
    <div class="section-title">Cari Seçimi ve Borç Bilgisi</div>
    <div class="filter-row">
        <div class="form-group">
            <label for="tahCariSearch">Cari</label>
            <input type="text" id="tahCariSearch" placeholder="Cari ismi yazmaya başlayın...">
            <div id="tahCariResults" class="dropdown-results"></div>
            <input type="hidden" id="tahCariId">
        </div>
        <div class="form-group">
            <label for="tahBorc">Güncel Borç</label>
            <input type="text" id="tahBorc" readonly value="0,00">
        </div>
        <div class="form-group">
            <label for="tahDate">Tahsilat Tarihi</label>
            <input type="date" id="tahDate">
        </div>
    </div>

    <!-- TAHSİLAT GİRİŞ FORMU -->
    <div class="section-title">Tahsilat Girişi</div>
    <div class="filter-row">
        <div class="form-group">
            <label for="tahAmount">Tahsil Edilen Tutar</label>
            <input type="number" step="0.01" id="tahAmount" placeholder="0.00">
        </div>
        <div class="form-group">
            <label for="tahType">Tahsilat Türü</label>
            <select id="tahType">
                <option value="TAH-NK">Nakit (TAH-NK)</option>
                <option value="TAH-BK">Banka (TAH-BK)</option>
                <option value="TAH-KK">Kredi Kartı (TAH-KK)</option>
                <option value="TAH-HV">Havale / EFT (TAH-HV)</option>
                <option value="TAH-ÇK">Çek (TAH-ÇK)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="tahNote">Açıklama</label>
            <input type="text" id="tahNote" placeholder="İsteğe bağlı not">
        </div>
    </div>

    <div class="btn-row">
        <button class="save-btn" onclick="saveTahsilat()">Tahsilatı Kaydet</button>
        <button class="back-btn" onclick="window.location.href='anamenu.php'">Ana Menüye Dön</button>
    </div>

    <!-- TAHSİLAT GEÇMİŞİ -->
    <div class="section-title">Cari Tahsilat Geçmişi</div>

    <div class="filter-row">
        <div class="form-group">
            <label for="tahStart">Başlangıç Tarihi</label>
            <input type="date" id="tahStart">
        </div>
        <div class="form-group">
            <label for="tahEnd">Bitiş Tarihi</label>
            <input type="date" id="tahEnd">
        </div>
        <div class="form-group">
            <label>&nbsp;</label>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="save-btn" onclick="loadTahsilatList()">Filtrele</button>
                <button class="save-btn" style="background:#2e7d32" onclick="downloadTahsilatCSV()">Excel'e Aktar (CSV)</button>
            </div>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Tarih</th>
            <th>Cari</th>
            <th>Tahsilat Türü</th>
            <th>Tutar</th>
            <th>Açıklama</th>
            <th>İşlem</th>
        </tr>
        </thead>
        <tbody id="tahsilatTableBody"></tbody>
    </table>

    <div id="tahNoDataMessage" class="no-data" style="display:none;">
        Seçilen kriterlere göre tahsilat bulunamadı.
    </div>

</div>

<script>
    const API_BASE = "";

    // ---- POST (DEBUG'LI) ----
    async function apiPost(endpoint, bodyObj) {
        const res = await fetch(API_BASE + endpoint, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(bodyObj || {})
        });

        const text = await res.text();
        console.log("DEBUG →", endpoint, "cevap:", text);

        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error("Gelen cevap JSON değil: " + text);
        }

        if (!res.ok || data.success === false) {
            throw new Error(data.message || "Sunucu hatası");
        }

        return data;
    }

    // ---- GET ----
    async function apiGet(endpoint) {
        const res = await fetch(API_BASE + endpoint);
        const text = await res.text();

        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error("Gelen cevap JSON değil: " + text);
        }

        if (!res.ok) throw new Error("Sunucu hatası");
        return data;
    }

    let currentTahsilatList = [];
    let allCariler = [];
    let hideCariTimeout = null;

    // ---- Cari Listesini Yükle (liste belleğe alınır) ----
    async function loadCariOptions() {
        try {
            allCariler = await apiGet("cari_liste.php"); // [{id, name, ...}]
        } catch (e) {
            console.error("Cariler alınamadı:", e);
            allCariler = [];
        }
    }

    function showCariDropdown(list) {
        const resultsDiv = document.getElementById("tahCariResults");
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
                document.getElementById("tahCariSearch").value = c.name;
                document.getElementById("tahCariId").value = c.id;
                resultsDiv.style.display = "none";
                // cari seçildiğinde borç ve listeyi yenile
                loadCariBalance();
                loadTahsilatList();
            };
            resultsDiv.appendChild(div);
        });

        resultsDiv.style.display = "block";
    }

    function filterCariList() {
        const term = (document.getElementById("tahCariSearch").value || "")
            .toLowerCase()
            .trim();
        const resultsDiv = document.getElementById("tahCariResults");

        document.getElementById("tahCariId").value = ""; // yeni arama, id sıfırlansın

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

    // ---- Cari Borç ----
    async function loadCariBalance() {
        const cariId = document.getElementById("tahCariId").value;
        const borcInput = document.getElementById("tahBorc");

        if (!cariId) {
            borcInput.value = "0,00";
            return;
        }

        try {
            const data = await apiPost("cari_bakiye.php", { cariId: cariId });
            const balance = parseFloat(data.balance || 0).toFixed(2);
            borcInput.value = balance.replace(".", ",") + " ₺";
        } catch (e) {
            console.error(e);
            borcInput.value = "Hata";
        }
    }

    // ---- Tahsilat Kaydet ----
    async function saveTahsilat() {
        const cariId     = document.getElementById("tahCariId").value;
        const dateVal    = document.getElementById("tahDate").value;
        const amountVal  = parseFloat(document.getElementById("tahAmount").value || "0");
        const typeVal    = document.getElementById("tahType").value;
        const noteVal    = document.getElementById("tahNote").value;

        if (!cariId || !dateVal || amountVal <= 0) {
            alert("Cari seçin, tarih girin ve tutar 0'dan büyük olmalı.");
            return;
        }

        try {
            const res = await apiPost("tahsilat_kaydet.php", {
                cariId, date: dateVal, amount: amountVal, typeCode: typeVal, note: noteVal
            });

            alert(res.message || "Tahsilat kaydedildi.");
            document.getElementById("tahAmount").value = "";
            document.getElementById("tahNote").value   = "";
            loadCariBalance();
            loadTahsilatList();
        } catch (e) {
            alert("Tahsilat kaydedilemedi: " + e.message);
        }
    }

    // ---- Tahsilat Listesi ----
    async function loadTahsilatList() {
        const cariId = document.getElementById("tahCariId").value;
        const start  = document.getElementById("tahStart").value;
        const end    = document.getElementById("tahEnd").value;

        if (!cariId) {
            currentTahsilatList = [];
            renderTahsilatTable();
            return;
        }

        try {
            currentTahsilatList = await apiPost("tahsilat_rapor.php", {
                cariId, startDate: start || "", endDate: end || ""
            });
            renderTahsilatTable();
        } catch (e) {
            alert("Tahsilat listesi alınamadı: " + e.message);
        }
    }

    // ---- Tablo Render ----
    function renderTahsilatTable() {
        const tbody = document.getElementById("tahsilatTableBody");
        const noData = document.getElementById("tahNoDataMessage");
        tbody.innerHTML = "";

        if (!currentTahsilatList.length) {
            noData.style.display = "block";
            return;
        }
        noData.style.display = "none";

        currentTahsilatList.forEach(t => {
            const tr = document.createElement("tr");
            const dateStr = new Date(t.date).toLocaleString("tr-TR");

            tr.innerHTML = `
                <td>${dateStr}</td>
                <td>${t.cariName}</td>
                <td>${t.typeCode}</td>
                <td>${t.amount}</td>
                <td>${t.note || ""}</td>
                <td><button onclick="deleteTahsilat(${t.id})" style="background:red;color:#fff;border:none;border-radius:6px;padding:4px 8px;">Sil</button></td>
            `;
            tbody.appendChild(tr);
        });
    }

    // ---- Tahsilat Sil ----
    async function deleteTahsilat(id) {
        if (!confirm("Bu tahsilatı silmek istiyor musunuz?")) return;
        try {
            const res = await apiPost("tahsilat_sil.php", { id });
            alert(res.message || "Silindi");
            currentTahsilatList = currentTahsilatList.filter(t => t.id != id);
            renderTahsilatTable();
            loadCariBalance();
        } catch (e) {
            alert("Silinemedi: " + e.message);
        }
    }

    // ---- EXCEL (CSV) Aktarma ----
    function downloadTahsilatCSV() {
        if (currentTahsilatList.length === 0) {
            alert("Liste boş, önce filtreleyin.");
            return;
        }

        const header = ["Tarih", "Cari", "Tahsilat Türü", "Tutar", "Açıklama"];
        const lines = [];
        lines.push(header.join(";"));

        currentTahsilatList.forEach(t => {
            const dateStr = new Date(t.date).toLocaleString("tr-TR");
            const row = [
                dateStr,
                t.cariName || "",
                t.typeCode || "",
                t.amount || "",
                t.note || ""
            ];

            const safeRow = row.map(v => `"${String(v).replace(/"/g, '""')}"`);
            lines.push(safeRow.join(";"));
        });

        const csv = "\uFEFF" + lines.join("\r\n");
        const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);

        const a = document.createElement("a");
        const today = new Date().toISOString().slice(0, 10);
        a.href = url;
        a.download = "tahsilat_raporu_" + today + ".csv";
        a.click();

        URL.revokeObjectURL(url);
    }

    // ---- Sayfa Açılışı ----
    window.onload = async () => {
        const today = new Date().toISOString().slice(0,10);
        document.getElementById("tahDate").value  = today;
        document.getElementById("tahStart").value = today;
        document.getElementById("tahEnd").value   = today;

        await loadCariOptions();

        const cariSearch = document.getElementById("tahCariSearch");
        const cariResults = document.getElementById("tahCariResults");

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

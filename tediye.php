<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Tediye İşlemleri</title>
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
            position: relative;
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
    <h2>Tediye İşlemleri</h2>

    <!-- CARİ ve BORÇ BİLGİSİ -->
    <div class="section-title">Cari Seçimi ve Borç Bilgisi</div>
    <div class="filter-row">
        <div class="form-group">
            <label for="tedCariSearch">Cari</label>
            <input type="text" id="tedCariSearch" placeholder="Cari ismi yazmaya başlayın...">
            <div id="tedCariResults" class="dropdown-results"></div>
            <input type="hidden" id="tedCariId">
        </div>
        <div class="form-group">
            <label for="tedBorc">Güncel Borç</label>
            <input type="text" id="tedBorc" readonly value="0,00">
        </div>
        <div class="form-group">
            <label for="tedDate">Tediye Tarihi</label>
            <input type="date" id="tedDate">
        </div>
    </div>

    <!-- TEDİYE GİRİŞ FORMU -->
    <div class="section-title">Tediye Girişi</div>
    <div class="filter-row">
        <div class="form-group">
            <label for="tedAmount">Ödeme Tutarı</label>
            <input type="number" step="0.01" id="tedAmount" placeholder="0.00">
        </div>
        <div class="form-group">
            <label for="tedType">Tediye Türü</label>
            <select id="tedType">
                <option value="TED-NK">Nakit (TED-NK)</option>
                <option value="TED-BK">Banka (TED-BK)</option>
                <option value="TED-KK">Kredi Kartı (TED-KK)</option>
                <option value="TED-HV">Havale / EFT (TED-HV)</option>
                <option value="TED-ÇK">Çek (TED-ÇK)</option>
            </select>
        </div>
        <div class="form-group">
            <label for="tedNote">Açıklama</label>
            <input type="text" id="tedNote" placeholder="İsteğe bağlı not">
        </div>
    </div>

    <div class="btn-row">
        <button class="save-btn" onclick="saveTediye()">Tediyeyi Kaydet</button>
        <button class="back-btn" onclick="window.location.href='anamenu.php'">Ana Menüye Dön</button>
    </div>

    <!-- TEDİYE GEÇMİŞİ -->
    <div class="section-title">Cari Tediye Geçmişi</div>

    <div class="filter-row">
        <div class="form-group">
            <label for="tedStart">Başlangıç Tarihi</label>
            <input type="date" id="tedStart">
        </div>
        <div class="form-group">
            <label for="tedEnd">Bitiş Tarihi</label>
            <input type="date" id="tedEnd">
        </div>
        <div class="form-group">
            <label>&nbsp;</label>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="save-btn" onclick="loadTediyeList()">Filtrele</button>
                <button class="save-btn" style="background:#2e7d32" onclick="downloadTediyeCSV()">Excel'e Aktar (CSV)</button>
            </div>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Tarih</th>
            <th>Cari</th>
            <th>Tediye Türü</th>
            <th>Tutar</th>
            <th>Açıklama</th>
            <th>İşlem</th>
        </tr>
        </thead>
        <tbody id="tediyeTableBody"></tbody>
    </table>

    <div id="tedNoDataMessage" class="no-data" style="display:none;">
        Seçilen kriterlere göre tediye bulunamadı.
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

    let currentTediyeList = [];
    let allCariler = [];
    let hideCariTimeout = null;

    async function loadCariOptions() {
        try {
            allCariler = await apiGet("cari_liste.php");
        } catch (e) {
            console.error("Cariler alınamadı:", e);
            allCariler = [];
        }
    }

    function showCariDropdown(list) {
        const resultsDiv = document.getElementById("tedCariResults");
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
                document.getElementById("tedCariSearch").value = c.name;
                document.getElementById("tedCariId").value = c.id;
                resultsDiv.style.display = "none";
                loadCariBalance();
                loadTediyeList();
            };
            resultsDiv.appendChild(div);
        });

        resultsDiv.style.display = "block";
    }

    function filterCariList() {
        const term = (document.getElementById("tedCariSearch").value || "")
            .toLowerCase()
            .trim();
        const resultsDiv = document.getElementById("tedCariResults");

        document.getElementById("tedCariId").value = "";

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

    async function loadCariBalance() {
        const cariId = document.getElementById("tedCariId").value;
        const borcInput = document.getElementById("tedBorc");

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

    async function saveTediye() {
        const cariId     = document.getElementById("tedCariId").value;
        const dateVal    = document.getElementById("tedDate").value;
        const amountVal  = parseFloat(document.getElementById("tedAmount").value || "0");
        const typeVal    = document.getElementById("tedType").value;
        const noteVal    = document.getElementById("tedNote").value;

        if (!cariId || !dateVal || amountVal <= 0) {
            alert("Cari seçin, tarih girin ve tutar 0'dan büyük olmalı.");
            return;
        }

        try {
            const res = await apiPost("tediye_kaydet.php", {
                cariId, date: dateVal, amount: amountVal, typeCode: typeVal, note: noteVal
            });

            alert(res.message || "Tediye kaydedildi.");
            document.getElementById("tedAmount").value = "";
            document.getElementById("tedNote").value   = "";
            loadCariBalance();
            loadTediyeList();
        } catch (e) {
            alert("Tediye kaydedilemedi: " + e.message);
        }
    }

    async function loadTediyeList() {
        const cariId = document.getElementById("tedCariId").value;
        const start  = document.getElementById("tedStart").value;
        const end    = document.getElementById("tedEnd").value;

        if (!cariId) {
            currentTediyeList = [];
            renderTediyeTable();
            return;
        }

        try {
            currentTediyeList = await apiPost("tediye_rapor.php", {
                cariId, startDate: start || "", endDate: end || ""
            });
            renderTediyeTable();
        } catch (e) {
            alert("Tediye listesi alınamadı: " + e.message);
        }
    }

    function renderTediyeTable() {
        const tbody = document.getElementById("tediyeTableBody");
        const noData = document.getElementById("tedNoDataMessage");
        tbody.innerHTML = "";

        if (!currentTediyeList.length) {
            noData.style.display = "block";
            return;
        }
        noData.style.display = "none";

        currentTediyeList.forEach(t => {
            const tr = document.createElement("tr");
            const dateStr = new Date(t.date).toLocaleString("tr-TR");

            tr.innerHTML = `
                <td>${dateStr}</td>
                <td>${t.cariName}</td>
                <td>${t.typeCode}</td>
                <td>${t.amount}</td>
                <td>${t.note || ""}</td>
                <td><button onclick="deleteTediye(${t.id})" style="background:red;color:#fff;border:none;border-radius:6px;padding:4px 8px;">Sil</button></td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function deleteTediye(id) {
        if (!confirm("Bu tediyeyi silmek istiyor musunuz?")) return;
        try {
            const res = await apiPost("tediye_sil.php", { id });
            alert(res.message || "Silindi");
            currentTediyeList = currentTediyeList.filter(t => t.id != id);
            renderTediyeTable();
            loadCariBalance();
        } catch (e) {
            alert("Silinemedi: " + e.message);
        }
    }

    function downloadTediyeCSV() {
        if (currentTediyeList.length === 0) {
            alert("Liste boş, önce filtreleyin.");
            return;
        }

        const header = ["Tarih", "Cari", "Tediye Türü", "Tutar", "Açıklama"];
        const lines = [];
        lines.push(header.join(";"));

        currentTediyeList.forEach(t => {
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
        a.download = "tediye_raporu_" + today + ".csv";
        a.click();

        URL.revokeObjectURL(url);
    }

    window.onload = async () => {
        const today = new Date().toISOString().slice(0,10);
        document.getElementById("tedDate").value  = today;
        document.getElementById("tedStart").value = today;
        document.getElementById("tedEnd").value   = today;

        await loadCariOptions();

        const cariSearch = document.getElementById("tedCariSearch");
        const cariResults = document.getElementById("tedCariResults");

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

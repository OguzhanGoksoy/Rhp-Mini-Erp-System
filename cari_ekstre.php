<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Cari Ekstresi</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background:#f0f0f0;
            margin:0;
            padding:20px;
            display:flex;
            justify-content:center;
        }
        .container {
            width:1100px;
            background:#fff;
            padding:25px;
            border-radius:12px;
            box-shadow:0 0 15px rgba(0,0,0,0.1);
        }
        h2 { text-align:center; margin-top:0; }

        .form-row {
            display:flex;
            flex-wrap:wrap;
            gap:10px;
            margin-bottom:10px;
        }
        .form-group {
            flex:1;
            min-width:220px;
            position:relative;
        }
        label {
            display:block;
            margin-bottom:4px;
            font-size:14px;
            font-weight:bold;
        }
        input[type="text"],
        input[type="date"] {
            width:100%;
            padding:8px;
            border-radius:8px;
            border:1px solid #ccc;
            box-sizing:border-box;
            font-size:14px;
        }

        .btn {
            padding:8px 14px;
            border-radius:8px;
            border:none;
            cursor:pointer;
            font-size:14px;
            color:#fff;
            background:#1976d2;
            transition:0.2s;
            white-space:nowrap;
        }
        .btn:hover { opacity:0.9; }
        .btn-excel { background:#2e7d32; }

        /* butonların gerçekten yan yana durması için */
        .form-group.btn-actions {
            flex:0 0 auto;
            display:flex;
            align-items:flex-end;
            gap:8px;
            min-width:220px;
        }
        .form-group.btn-actions label {
            margin-bottom:0;
        }

        .back-btn {
            width:100%;
            margin-top:15px;
            padding:10px;
            border-radius:8px;
            border:none;
            cursor:pointer;
            font-size:14px;
            color:#fff;
            background:#777;
        }

        table {
            width:100%;
            border-collapse:collapse;
            margin-top:15px;
        }
        th, td {
            border:1px solid #ddd;
            padding:6px;
            text-align:center;
            font-size:13px;
        }
        th { background:#f5f5f5; }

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
            padding:6px 8px;
            cursor:pointer;
            font-size:13px;
        }
        .dropdown-item:hover {
            background:#eee;
        }
        .dropdown-empty {
            padding:6px 8px;
            font-size:12px;
            color:#777;
        }
        .summary {
            margin-top:10px;
            font-size:13px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Cari Ekstresi</h2>

    <div class="form-row">
        <div class="form-group">
            <label for="cariSearch">Cari</label>
            <input type="text" id="cariSearch" autocomplete="off" placeholder="Cari ismi yazmaya başlayın...">
            <div id="cariResults" class="dropdown-results"></div>
            <input type="hidden" id="selectedCariId">
        </div>
        <div class="form-group">
            <label for="startDate">Başlangıç Tarihi</label>
            <input type="date" id="startDate">
        </div>
        <div class="form-group">
            <label for="endDate">Bitiş Tarihi</label>
            <input type="date" id="endDate">
        </div>

        <!-- Butonlar gerçekten yan yana -->
        <div class="form-group btn-actions">
            <label>&nbsp;</label>
            <button class="btn" onclick="loadEkstre()">Listele</button>
            <button class="btn btn-excel" onclick="downloadEkstreCSV()">Excel'e Aktar (CSV)</button>
        </div>
    </div>

    <div class="summary" id="summaryText"></div>

    <table>
        <thead>
        <tr>
            <th>Tarih</th>
            <th>Tür</th>
            <th>Açıklama</th>
            <th>Borç</th>
            <th>Alacak</th>
            <th>Bakiye</th>
        </tr>
        </thead>
        <tbody id="ekstreBody"></tbody>
    </table>

    <button class="back-btn" onclick="window.location.href='anamenu.php'">Ana Menüye Dön</button>
</div>

<script>
    const API_BASE = "";

    let allCariler = [];
    let hideCariTimeout = null;
    let lastEkstreData = [];

    async function apiGet(endpoint) {
        const res = await fetch(API_BASE + endpoint);
        const data = await res.json();
        if (!res.ok) throw new Error("Sunucu hatası");
        return data;
    }

    async function apiPost(endpoint, bodyObj) {
        const res = await fetch(API_BASE + endpoint, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(bodyObj || {})
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.success === false) {
            throw new Error(data.message || "Sunucu hatası");
        }
        return data;
    }

    async function loadCaris() {
        try {
            const rows = await apiGet("cari_liste.php");
            allCariler = rows.map(r => ({
                id:   r.id,
                name: r.name
            }));
        } catch (e) {
            console.error(e);
            alert("Cariler yüklenemedi: " + e.message);
        }
    }

    function showDropdown(resultsDiv, list, onClickItem) {
        resultsDiv.innerHTML = "";

        if (!list || list.length === 0) {
            const div = document.createElement("div");
            div.className = "dropdown-empty";
            div.textContent = "Sonuç bulunamadı";
            resultsDiv.appendChild(div);
            resultsDiv.style.display = "block";
            return;
        }

        list.forEach(obj => {
            const div = document.createElement("div");
            div.className = "dropdown-item";
            div.textContent = obj.name;
            div.onclick = () => onClickItem(obj);
            resultsDiv.appendChild(div);
        });

        resultsDiv.style.display = "block";
    }

    function filterCariList() {
        const term = document.getElementById("cariSearch").value.toLowerCase().trim();
        const resultsDiv = document.getElementById("cariResults");
        document.getElementById("selectedCariId").value = "";

        if (term === "") {
            resultsDiv.style.display = "none";
            resultsDiv.innerHTML = "";
            return;
        }

        const filtered = allCariler.filter(c =>
            (c.name || "").toLowerCase().includes(term)
        );

        showDropdown(resultsDiv, filtered, (c) => {
            document.getElementById("cariSearch").value = c.name;
            document.getElementById("selectedCariId").value = c.id;
            resultsDiv.style.display = "none";
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        loadCaris();

        const cariSearch  = document.getElementById("cariSearch");
        const cariResults = document.getElementById("cariResults");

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

        // cariler sayfasından linkle gelirsen diye (cari_ekstre.php?cari_id=1&cari_name=Ahmet)
        const params = new URLSearchParams(window.location.search);
        const cid   = params.get("cari_id");
        const cname = params.get("cari_name");
        if (cid && cname) {
            document.getElementById("selectedCariId").value = cid;
            document.getElementById("cariSearch").value = cname;
        }
    });

    async function loadEkstre() {
        const cariId    = document.getElementById("selectedCariId").value;
        const startDate = document.getElementById("startDate").value;
        const endDate   = document.getElementById("endDate").value;

        if (!cariId) {
            alert("Cari seçmelisiniz.");
            return;
        }

        try {
            const res = await apiPost("cari_ekstre_api.php", {
                cariId,
                startDate,
                endDate
            });

            const tbody   = document.getElementById("ekstreBody");
            const summary = document.getElementById("summaryText");
            tbody.innerHTML = "";
            summary.textContent = "";
            lastEkstreData = res.movements || [];

            let toplamBorc   = 0;
            let toplamAlacak = 0;
            let sonBakiye    = 0;

            if (res.movements && res.movements.length > 0) {
                res.movements.forEach(m => {
                    toplamBorc   += m.borc;
                    toplamAlacak += m.alacak;
                    sonBakiye     = m.balance;

                    const tr = document.createElement("tr");
                    tr.innerHTML = `
                        <td>${m.date}</td>
                        <td>${m.type}</td>
                        <td>${m.description}</td>
                        <td>${m.borc.toFixed(2)}</td>
                        <td>${m.alacak.toFixed(2)}</td>
                        <td>${m.balance.toFixed(2)}</td>
                    `;
                    tbody.appendChild(tr);
                });

                summary.textContent =
                    "Toplam Borç: " + toplamBorc.toFixed(2) +
                    " | Toplam Alacak: " + toplamAlacak.toFixed(2) +
                    " | Bakiye: " + sonBakiye.toFixed(2);
            } else {
                const tr = document.createElement("tr");
                tr.innerHTML = `<td colspan="6">Kayıt bulunamadı.</td>`;
                tbody.appendChild(tr);
            }
        } catch (e) {
            alert("Ekstre yüklenemedi: " + e.message);
        }
    }

    function downloadEkstreCSV() {
        if (!lastEkstreData || lastEkstreData.length === 0) {
            alert("Önce 'Listele' ile ekstreyi getirin.");
            return;
        }

        const header = ["Tarih", "Tür", "Açıklama", "Borç", "Alacak", "Bakiye"];
        const lines = [];
        lines.push(header.join(";"));

        lastEkstreData.forEach(m => {
            const row = [
                m.date || "",
                m.type || "",
                m.description || "",
                (m.borc ?? 0).toFixed(2),
                (m.alacak ?? 0).toFixed(2),
                (m.balance ?? 0).toFixed(2)
            ];
            const safeRow = row.map(v => `"${String(v).replace(/"/g, '""')}"`);
            lines.push(safeRow.join(";"));
        });

        const csv  = "\uFEFF" + lines.join("\r\n");
        const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
        const url  = URL.createObjectURL(blob);

        const a = document.createElement("a");
        const today = new Date().toISOString().slice(0,10);
        a.href = url;
        a.download = "cari_ekstresi_" + today + ".csv";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);

        URL.revokeObjectURL(url);
    }
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Cariler</title>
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
        .form-group { margin-bottom: 10px; }
        label {
            display: block;
            margin-bottom: 4px;
            font-size: 14px;
            font-weight: bold;
        }
        input[type="text"],
        textarea {
            width: 100%;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }
        textarea { resize: vertical; }
        .save-btn, .back-btn {
            width: 100%;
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
        th {
            background: #f5f5f5;
            font-weight: bold;
        }
        .small-input {
            width: 120px;
            padding: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 12px;
        }
        .row-save-btn, .row-delete-btn {
            padding: 5px 10px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            transition: 0.2s;
            margin: 1px;
            color: #fff;
        }
        .row-save-btn { background: #4CAF50; }
        .row-delete-btn { background: #e53935; }
        .row-save-btn:hover, .row-delete-btn:hover { opacity: 0.9; }
        .no-data { text-align: center; margin-top: 10px; color:#666; }

        .filter-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
            margin-bottom: 5px;
        }
        .filter-row .form-group {
            flex: 1;
            min-width: 250px;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }
        .small-btn-green {
            padding: 8px 10px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            cursor: pointer;
            white-space: nowrap;
            background: #4CAF50;
            color: white;
            transition: 0.2s;
        }
        .small-btn-green:hover { opacity: 0.9; }
        .small-btn-excel {
            padding: 8px 10px;
            border-radius: 8px;
            border: none;
            font-size: 14px;
            cursor: pointer;
            white-space: nowrap;
            background: #2e7d32;
            color: white;
            transition: 0.2s;
        }
        .small-btn-excel:hover { opacity: 0.9; }
    </style>
</head>
<body>
<div class="container">
    <h2>Cariler</h2>

    <h3>Cari Ekle</h3>
    <div class="form-group">
        <label for="cariFullName">Ad Soyad</label>
        <input type="text" id="cariFullName" placeholder="Örn: Ahmet Yılmaz">
    </div>
    <div class="form-group">
        <label for="cariCompany">İş Yeri Adı</label>
        <input type="text" id="cariCompany" placeholder="Örn: Ahmet Ticaret Ltd. Şti.">
    </div>
    <div class="form-group">
        <label for="cariTaxId">TC / Vergi No</label>
        <input type="text" id="cariTaxId" placeholder="Örn: 11111111111 veya 1234567890">
    </div>
    <div class="form-group">
        <label for="cariCountry">Ülke</label>
        <input type="text" id="cariCountry" placeholder="Örn: Türkiye">
    </div>
    <div class="form-group">
        <label for="cariCity">İl</label>
        <input type="text" id="cariCity" placeholder="Örn: İstanbul">
    </div>
    <div class="form-group">
        <label for="cariDistrict">İlçe</label>
        <input type="text" id="cariDistrict" placeholder="Örn: Kadıköy">
    </div>
    <div class="form-group">
        <label for="cariAddress">Adres</label>
        <textarea id="cariAddress" rows="3" placeholder="Sokak, cadde, kapı no vb."></textarea>
    </div>
    <div class="form-group">
        <label for="cariTaxOffice">Vergi Dairesi</label>
        <input type="text" id="cariTaxOffice" placeholder="Örn: Kadıköy Vergi Dairesi">
    </div>
    <button class="save-btn" onclick="cariKaydet()">Cari Kaydet</button>
    <!-- Yeni eklenen Ana Menü butonu (alt alta) -->
    <button class="back-btn" onclick="window.location.href='index.php'">Ana Menü</button>

    <h3 style="margin-top:25px;">Cari Listesi / Düzenle</h3>

    <!-- ARAMA + EXCEL -->
    <div class="filter-row">
        <div class="form-group">
            <label for="cariSearch">Cari Ara</label>
            <input type="text" id="cariSearch" placeholder="İsim, işyeri, vergi no, il, ilçe...">
        </div>
    </div>
    <div class="filter-actions">
        <button class="small-btn-green" type="button" onclick="applyCariFilter()">Filtrele</button>
        <button class="small-btn-excel" type="button" onclick="downloadCariCSV()">Excel'e Aktar (CSV)</button>
    </div>

    <table>
        <thead>
        <tr>
            <th>Görünen İsim</th>
            <th>Ad Soyad</th>
            <th>İş Yeri</th>
            <th>TC / Vergi No</th>
            <th>Ülke</th>
            <th>İl</th>
            <th>İlçe</th>
            <th>Vergi Dairesi</th>
            <th>İşlem</th>
        </tr>
        </thead>
        <tbody id="cariTableBody"></tbody>
    </table>
    <div id="cariNoDataMessage" class="no-data" style="display:none;">
        Kayıtlı cari bulunamadı.
    </div>

    <button class="back-btn" onclick="window.location.href='anamenu.php'">Ana Menüye Dön</button>
</div>

<script>
    const API_BASE = "";

    let allCariler = [];      // Sunucudan gelen tüm kayıtlar
    let filteredCariler = []; // Filtrelenmiş liste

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

    async function cariKaydet() {
        const fullName   = document.getElementById("cariFullName").value.trim();
        const company    = document.getElementById("cariCompany").value.trim();
        const taxId      = document.getElementById("cariTaxId").value.trim();
        const country    = document.getElementById("cariCountry").value.trim();
        const city       = document.getElementById("cariCity").value.trim();
        const district   = document.getElementById("cariDistrict").value.trim();
        const address    = document.getElementById("cariAddress").value.trim();
        const taxOffice  = document.getElementById("cariTaxOffice").value.trim();

        if (!fullName && !company) {
            alert("En az Ad Soyad veya İş Yeri Adı dolu olmalı!");
            return;
        }

        try {
            const result = await apiPost("cari_ekle.php", {
                fullName, company, taxId, country, city, district, address, taxOffice
            });
            alert("Cari kaydedildi! (ID: " + result.id + ")");
            document.getElementById("cariFullName").value  = "";
            document.getElementById("cariCompany").value   = "";
            document.getElementById("cariTaxId").value     = "";
            document.getElementById("cariCountry").value   = "";
            document.getElementById("cariCity").value      = "";
            document.getElementById("cariDistrict").value  = "";
            document.getElementById("cariAddress").value   = "";
            document.getElementById("cariTaxOffice").value = "";
            await loadCariler(); // listeyi tazele
        } catch (e) {
            alert("Hata: " + e.message);
        }
    }

    async function getCarilerServer() {
        return await apiGet("cari_liste.php");
    }

    // Sunucudan carileri çek, ardından filtre uygula
    async function loadCariler() {
        const noData = document.getElementById("cariNoDataMessage");
        try {
            allCariler = await getCarilerServer();
        } catch (e) {
            alert("Cariler alınamadı: " + e.message);
            allCariler = [];
            filteredCariler = [];
            renderCariTable();
            noData.style.display = "block";
            return;
        }
        applyCariFilter(); // mevcut aramaya göre filtrele
    }

    // Arama / filtre
    function applyCariFilter() {
        const search = (document.getElementById("cariSearch").value || "").trim().toLowerCase();
        const noData = document.getElementById("cariNoDataMessage");

        if (!allCariler || allCariler.length === 0) {
            filteredCariler = [];
            renderCariTable();
            noData.style.display = "block";
            return;
        }

        if (!search) {
            filteredCariler = allCariler.slice();
        } else {
            filteredCariler = allCariler.filter(c => {
                return [
                    c.name,
                    c.full_name,
                    c.company,
                    c.tax_id,
                    c.country,
                    c.city,
                    c.district,
                    c.tax_office
                ]
                    .map(x => (x || "").toString().toLowerCase())
                    .some(val => val.includes(search));
            });
        }

        renderCariTable();
        noData.style.display = filteredCariler.length === 0 ? "block" : "none";
    }

    // Tablonun çizimi
    function renderCariTable() {
        const tbody = document.getElementById("cariTableBody");
        tbody.innerHTML = "";

        if (!filteredCariler || filteredCariler.length === 0) {
            return;
        }

        filteredCariler.forEach(c => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td><input class="small-input" type="text" id="c_name_${c.id}" value="${c.name || ''}"></td>
                <td><input class="small-input" type="text" id="c_fullName_${c.id}" value="${c.full_name || ''}"></td>
                <td><input class="small-input" type="text" id="c_company_${c.id}" value="${c.company || ''}"></td>
                <td><input class="small-input" type="text" id="c_taxId_${c.id}" value="${c.tax_id || ''}"></td>
                <td><input class="small-input" type="text" id="c_country_${c.id}" value="${c.country || ''}"></td>
                <td><input class="small-input" type="text" id="c_city_${c.id}" value="${c.city || ''}"></td>
                <td><input class="small-input" type="text" id="c_district_${c.id}" value="${c.district || ''}"></td>
                <td><input class="small-input" type="text" id="c_taxOffice_${c.id}" value="${c.tax_office || ''}"></td>
                <td>
                    <button class="row-save-btn" onclick="saveCari(${c.id})">Kaydet</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function saveCari(id) {
        const name      = document.getElementById("c_name_" + id).value.trim();
        const fullName  = document.getElementById("c_fullName_" + id).value.trim();
        const company   = document.getElementById("c_company_" + id).value.trim();
        const taxId     = document.getElementById("c_taxId_" + id).value.trim();
        const country   = document.getElementById("c_country_" + id).value.trim();
        const city      = document.getElementById("c_city_" + id).value.trim();
        const district  = document.getElementById("c_district_" + id).value.trim();
        const taxOffice = document.getElementById("c_taxOffice_" + id).value.trim();

        if (!name) {
            alert("Görünen isim boş olamaz!");
            return;
        }

        try {
            await apiPost("cari_guncelle.php", {
                id, name, fullName, company, taxId, country, city, district, taxOffice
            });
            alert("Cari güncellendi!");
            await loadCariler();
        } catch (e) {
            alert("Hata: " + e.message);
        }
    }

    async function deleteCariUI(id) {
        if (!confirm("Bu cariyi silmek istediğine emin misin?")) return;
        try {
            await apiPost("cari_sil.php", { id });
            await loadCariler();
        } catch (e) {
            alert("Hata: " + e.message);
        }
    }

    // Excel (CSV) export – filtrelenmiş liste üzerinden
    function downloadCariCSV() {
        const data = (filteredCariler && filteredCariler.length > 0)
            ? filteredCariler
            : allCariler;

        if (!data || data.length === 0) {
            alert("Dışa aktarılacak cari bulunamadı.");
            return;
        }

        const header = [
            "Görünen İsim",
            "Ad Soyad",
            "İş Yeri",
            "TC_Vergi_No",
            "Ülke",
            "İl",
            "İlçe",
            "Vergi_Dairesi"
        ];

        const rows = data.map(c => [
            c.name || "",
            c.full_name || "",
            c.company || "",
            c.tax_id || "",
            c.country || "",
            c.city || "",
            c.district || "",
            c.tax_office || ""
        ]);

        const allRows = [header, ...rows];

        const csvContent = "\uFEFF" +       // <<< UTF-8 BOM EKLİYORUZ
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
        a.download = "cari_listesi.csv";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    // Arama kutusunda Enter'a basınca filtrele
    const cariSearchInput = document.getElementById("cariSearch");
    cariSearchInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            applyCariFilter();
        }
    });

    window.onload = loadCariler;
</script>
</body>
</html>

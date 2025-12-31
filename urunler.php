<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ürün Ekle</title>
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
            width: 600px;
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
        input[type="number"] {
            width: 100%;
            padding: 8px;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }
        .save-btn, .back-btn, .excel-btn {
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
        .excel-btn { background: #1976D2; }
        .back-btn { background: #777; font-size: 14px; }
        .save-btn:hover, .back-btn:hover, .excel-btn:hover { opacity: 0.9; }

        .no-data { text-align: center; margin-top: 10px; color:#666; }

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
            z-index: 1000;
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
    <h2>Ürün Ekle</h2>

    <!-- İstersen buraya liste sayfasına git butonu -->
    <button class="excel-btn" onclick="window.location.href='urunekranlistele.php'">
        Stok Listesine Git
    </button>

    <h3 style="margin-top:20px;">Ürün Bilgileri</h3>

    <div class="form-group">
        <label for="urunName">Ürün Adı</label>
        <input type="text" id="urunName" placeholder="Örn: Kalem">
    </div>

    <!-- İSİMLE ÜRÜN ARAMA (OTOCOMPLETE) -->
    <div class="form-group" style="position:relative;">
        <label for="urunSearch">Ürün Ara (İsimle)</label>
        <input type="text" id="urunSearch" placeholder="Örn: ataç, kalem..." autocomplete="off">
        <div id="urunSearchResults" class="dropdown-results"></div>
    </div>

    <div class="form-group">
        <label for="urunBarcode">Barkod</label>
        <input type="text" id="urunBarcode" placeholder="Örn: 8690000000000">
    </div>

    <!-- Satış / Alış / Stok alanları ÜRÜN EKLE bölümünden kaldırılmıştı, aynı şekilde bırakıyoruz -->
    <button class="save-btn" onclick="urunKaydet()">Ürünü Kaydet</button>

    <button class="back-btn" onclick="window.location.href='index.php'">Ana Menüye Dön</button>
</div>

<script>
    const API_BASE = "";
    let allProducts = [];
    let hideProductSearchTimeout = null;

    async function apiPost(endpoint, bodyObj) {
        const res = await fetch(API_BASE + endpoint, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(bodyObj || {})
        });
        const text = await res.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error("Geçersiz JSON yanıtı:", text);
            throw new Error("Geçersiz JSON yanıtı");
        }
        if (!res.ok || data.success === false) {
            throw new Error(data.message || "Sunucu hatası");
        }
        return data;
    }

    async function apiGet(endpoint) {
        const res = await fetch(API_BASE + endpoint);
        const text = await res.text();
        if (!res.ok) throw new Error("Sunucu hatası: " + text);
        try {
            return JSON.parse(text);
        } catch (e) {
            console.error("Geçersiz JSON yanıtı:", text);
            throw new Error("Geçersiz JSON yanıtı");
        }
    }

    // Sunucudan ürün listesini çek (autocomplete için)
    async function getProductsServer() {
        // id, name, barcode, price, cost_price, stock bekliyoruz
        return await apiGet("urun_liste.php");
    }

    async function loadProducts() {
        try {
            allProducts = await getProductsServer();
        } catch (e) {
            console.error("Ürün listesi alınamadı (autocomplete çalışmayabilir):", e.message);
        }
    }

    // barkoddan ürün çek
    async function barkoddanUrunGetir(barcode) {
        if (!barcode) return;
        try {
            const data = await apiGet("urun_getir.php?barcode=" + encodeURIComponent(barcode));
            if (!data.found) {
                document.getElementById("urunName").value = "";
                return;
            }
            const p = data.product;
            document.getElementById("urunName").value = p.name || "";
        } catch (e) {
            alert("Ürün bilgisi alınamadı: " + e.message);
        }
    }

    // yeni ürün kaydet
    async function urunKaydet() {
        const name    = document.getElementById("urunName").value.trim();
        const barcode = document.getElementById("urunBarcode").value.trim();

        if (!name)    return alert("Ürün adı boş olamaz!");
        if (!barcode) return alert("Barkod boş olamaz!");

        // Ekleme ekranından satış / alış / stok girilmiyor
        const satis = 0;
        const alis  = 0;
        const stock = 0;

        try {
            const result = await apiPost("urun_ekle.php", {
                name,
                barcode,
                price: satis,
                cost_price: alis,
                stock
            });
            alert((result.message || "Ürün kaydedildi") + " (ID: " + result.id + ")");

            // alanları temizle
            document.getElementById("urunName").value    = "";
            document.getElementById("urunBarcode").value = "";
            document.getElementById("urunSearch").value  = "";

            // autocomplete listesini güncelle
            await loadProducts();
        } catch (e) {
            alert("Hata: " + e.message);
        }
    }

    // üstte isimle arama (autocomplete)
    function filterUrunSearch() {
        const term = document.getElementById("urunSearch").value.toLowerCase().trim();
        const listDiv = document.getElementById("urunSearchResults");

        if (!term) {
            listDiv.style.display = "none";
            listDiv.innerHTML = "";
            return;
        }

        const filtered = allProducts.filter(p =>
            (p.name || "").toLowerCase().startsWith(term)
        );

        renderUrunSearchList(filtered);
    }

    function renderUrunSearchList(list) {
        const listDiv = document.getElementById("urunSearchResults");
        listDiv.innerHTML = "";

        if (!list || list.length === 0) {
            const div = document.createElement("div");
            div.className = "dropdown-empty";
            div.textContent = "Sonuç bulunamadı";
            listDiv.appendChild(div);
            listDiv.style.display = "block";
            return;
        }

        list.forEach(p => {
            const div = document.createElement("div");
            div.className = "dropdown-item";
            div.textContent = p.name + (p.barcode ? " (" + p.barcode + ")" : "");
            div.onclick = () => selectUrunFromSearch(p);
            listDiv.appendChild(div);
        });

        listDiv.style.display = "block";
    }

    function selectUrunFromSearch(p) {
        document.getElementById("urunSearch").value  = p.name;
        document.getElementById("urunName").value    = p.name;
        document.getElementById("urunBarcode").value = p.barcode || "";
        document.getElementById("urunSearchResults").style.display = "none";
    }

    window.onload = function () {
        // autocomplete için ürünleri çek
        loadProducts();

        const barkodInput = document.getElementById("urunBarcode");
        barkodInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                const barcode = this.value.trim();
                barkoddanUrunGetir(barcode);
            }
        });

        const urunSearch = document.getElementById("urunSearch");
        const urunSearchResults = document.getElementById("urunSearchResults");

        urunSearch.addEventListener("input", filterUrunSearch);
        urunSearch.addEventListener("focus", () => {
            if (urunSearch.value.trim() !== "") filterUrunSearch();
        });
        urunSearch.addEventListener("blur", () => {
            hideProductSearchTimeout = setTimeout(() => {
                urunSearchResults.style.display = "none";
            }, 200);
        });
        urunSearchResults.addEventListener("mousedown", () => {
            if (hideProductSearchTimeout) clearTimeout(hideProductSearchTimeout);
        });
    };
</script>
</body>
</html>

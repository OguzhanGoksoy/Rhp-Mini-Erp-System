<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ürün Satışı</title>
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
            width:1000px;
            background:#fff;
            padding:20px;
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
            min-width:200px;
            position:relative;
        }
        label {
            display:block;
            font-size:13px;
            margin-bottom:3px;
            font-weight:bold;
        }
        input[type="text"], input[type="number"] {
            width:100%;
            padding:7px;
            border-radius:8px;
            border:1px solid #ccc;
            box-sizing:border-box;
            font-size:14px;
        }
        .btn {
            padding:8px 14px;
            border:none;
            border-radius:8px;
            cursor:pointer;
            font-size:14px;
            color:#fff;
            background:#1976d2;
            margin-top:18px;
        }
        .btn:hover { opacity:0.9; }
        .btn-danger { background:#c62828; }
        .btn-success { background:#2e7d32; }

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
        .right { text-align:right; }
        .total-row td {
            font-weight:bold;
            background:#fafafa;
        }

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
    </style>
</head>
<body>
<div class="container">
    <h2>Ürün Satışı</h2>

    <!-- CARİ / MÜŞTERİ SEÇİMİ -->
    <div class="form-row">
        <div class="form-group">
            <label for="cariSearch">Müşteri (Cari)</label>
            <input type="text" id="cariSearch" autocomplete="off" placeholder="Müşteri ismi yazmaya başlayın...">
            <div id="cariResults" class="dropdown-results"></div>
            <input type="hidden" id="selectedCariId">
        </div>
    </div>

    <!-- ÜRÜN SEÇİMİ -->
    <div class="form-row">
        <div class="form-group">
            <label for="barcodeInput">Barkod</label>
            <input type="text" id="barcodeInput" placeholder="Barkod okutun / yazın">
        </div>
        <div class="form-group">
            <label for="productNameSearch">Ürün</label>
            <input type="text" id="productNameSearch" autocomplete="off" placeholder="Ürün ismi yazmaya başlayın...">
            <div id="productResults" class="dropdown-results"></div>
        </div>
        <div class="form-group">
            <label for="qtyInput">Miktar</label>
            <input type="number" id="qtyInput" value="1" min="1" step="1">
        </div>
        <div class="form-group">
            <label for="priceInput">Birim Satış Fiyatı (KDV Hariç)</label>
            <input type="number" id="priceInput" value="0" min="0" step="0.01">
        </div>
        <div class="form-group">
            <label for="kdvInput">KDV (%)</label>
            <input type="number" id="kdvInput" value="18" min="0" step="1">
        </div>
        <div class="form-group" style="max-width:140px;">
            <button class="btn" onclick="addItem()">Listeye Ekle</button>
        </div>
    </div>

    <!-- LİSTE TABLOSU -->
    <table>
        <thead>
        <tr>
            <th>Ürün</th>
            <th>Barkod</th>
            <th>Miktar</th>
            <th>Birim Fiyat (Net)</th>
            <th>KDV %</th>
            <th>KDV Tutarı</th>
            <th>Toplam (KDV Dahil)</th>
            <th>Sil</th>
        </tr>
        </thead>
        <tbody id="itemsTableBody"></tbody>
        <tfoot>
        <tr class="total-row">
            <td colspan="6" class="right">Genel Toplam (KDV Dahil):</td>
            <td id="grandTotal">0.00</td>
            <td></td>
        </tr>
        </tfoot>
    </table>

    <div style="margin-top:15px; display:flex; gap:10px;">
        <button class="btn btn-success" onclick="saveSale()">Satışı Kaydet</button>
        <button class="btn btn-danger" onclick="clearSale()">Temizle</button>
        <button class="btn" style="background:#777;" onclick="window.location.href='anamenu.php'">Ana Menü</button>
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
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error("Sunucu JSON döndürmedi: " + text);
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
            throw new Error("Sunucu JSON döndürmedi: " + text);
        }
        if (!res.ok) throw new Error("Sunucu hatası");
        return data;
    }

    let currentItems       = [];
    let allCariler         = [];
    let allProducts        = [];
    let hideCariTimeout    = null;
    let hideProductTimeout = null;

    // ---- CARİLER ----
    async function loadCaris() {
        try {
            const rows = await apiGet("cari_liste.php");
            allCariler = rows.map(r => ({ id: r.id, name: r.name }));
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

        if (!term) {
            resultsDiv.style.display = "none";
            resultsDiv.innerHTML = "";
            return;
        }

        const filtered = allCariler.filter(c =>
            (c.name || "").toLowerCase().startsWith(term)
        );
        showDropdown(resultsDiv, filtered, c => {
            document.getElementById("cariSearch").value = c.name;
            document.getElementById("selectedCariId").value = c.id;
            resultsDiv.style.display = "none";
        });
    }

    // ---- ÜRÜNLER ----
    async function loadProducts() {
        try {
            const rows = await apiGet("urun_liste.php");
            allProducts = rows.map(r => ({
                id:      r.id,
                name:    r.name,
                barcode: r.barcode,
                price:   r.price       // satış fiyatı
            }));
        } catch (e) {
            console.error(e);
            alert("Ürünler yüklenemedi: " + e.message);
        }
    }

    function filterProductList() {
        const term = document.getElementById("productNameSearch").value.toLowerCase().trim();
        const resultsDiv = document.getElementById("productResults");

        if (!term) {
            resultsDiv.style.display = "none";
            resultsDiv.innerHTML = "";
            return;
        }

        const filtered = allProducts.filter(p =>
            (p.name || "").toLowerCase().startsWith(term)
        );

        showDropdown(resultsDiv, filtered, p => {
            document.getElementById("productNameSearch").value = p.name;
            document.getElementById("barcodeInput").value = p.barcode || "";
            document.getElementById("priceInput").value = p.price != null ? p.price : 0;
            document.getElementById("qtyInput").value = 1;
            document.getElementById("kdvInput").value = 18;
            resultsDiv.style.display = "none";
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        loadCaris();
        loadProducts();

        const cariSearch     = document.getElementById("cariSearch");
        const cariResults    = document.getElementById("cariResults");
        const productSearch  = document.getElementById("productNameSearch");
        const productResults = document.getElementById("productResults");

        // cari events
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

        // ürün events
        productSearch.addEventListener("input", filterProductList);
        productSearch.addEventListener("focus", () => {
            if (productSearch.value.trim() !== "") filterProductList();
        });
        productSearch.addEventListener("blur", () => {
            hideProductTimeout = setTimeout(() => {
                productResults.style.display = "none";
            }, 200);
        });
        productResults.addEventListener("mousedown", () => {
            if (hideProductTimeout) clearTimeout(hideProductTimeout);
        });

        // barkod enter
        document.getElementById("barcodeInput").addEventListener("keydown", async (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                await fetchProductByBarcode();
            }
        });
    });

    async function fetchProductByBarcode() {
        const barcode = document.getElementById("barcodeInput").value.trim();
        if (!barcode) return;

        try {
            const product = await apiPost("urun_bul.php", { barcode });
            document.getElementById("productNameSearch").value = product.name || "";
            document.getElementById("priceInput").value       = product.price != null ? product.price : 0;
            document.getElementById("qtyInput").value         = 1;
            document.getElementById("kdvInput").value         = 18;
            document.getElementById("qtyInput").focus();
        } catch (e) {
            alert("Ürün bulunamadı: " + e.message);
            document.getElementById("productNameSearch").value = "";
            document.getElementById("priceInput").value        = 0;
        }
    }

    // ---- LİSTEYE EKLE ----
    function addItem() {
        const barcode     = document.getElementById("barcodeInput").value.trim();
        const productName = document.getElementById("productNameSearch").value.trim();
        let   qty         = parseInt(document.getElementById("qtyInput").value, 10);
        const price       = parseFloat(document.getElementById("priceInput").value);   // NET satış
        let   kdvPercent  = parseFloat(document.getElementById("kdvInput").value);

        if (!productName) {
            alert("Önce ürün seçin (barkod veya isim).");
            return;
        }
        if (isNaN(qty) || qty <= 0) {
            alert("Miktar 0'dan büyük tam sayı olmalı.");
            return;
        }
        if (isNaN(price) || price < 0) {
            alert("Birim fiyat geçerli olmalı.");
            return;
        }
        if (isNaN(kdvPercent) || kdvPercent < 0) {
            kdvPercent = 0;
        }

        qty = Math.round(qty);

        const netTotal   = qty * price;
        const kdvAmount  = netTotal * (kdvPercent / 100);
        const totalGross = netTotal + kdvAmount;

        currentItems.push({
            barcode,
            productName,
            qty,
            price,              // net satış fiyatı
            kdv_oran:  kdvPercent,
            net_total: netTotal,
            kdv_tutar: kdvAmount,
            total:     totalGross
        });

        renderItems();

        document.getElementById("barcodeInput").value = "";
        document.getElementById("productNameSearch").value = "";
        document.getElementById("qtyInput").value = 1;
        document.getElementById("priceInput").value = 0;
        document.getElementById("kdvInput").value = 18;
        document.getElementById("barcodeInput").focus();
    }

    function renderItems() {
        const tbody = document.getElementById("itemsTableBody");
        tbody.innerHTML = "";
        let grandTotal = 0;

        currentItems.forEach((item, idx) => {
            grandTotal += item.total;
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td>${item.productName}</td>
                <td>${item.barcode}</td>
                <td>${item.qty}</td>
                <td>${item.price.toFixed(2)}</td>
                <td>${item.kdv_oran}</td>
                <td>${item.kdv_tutar.toFixed(2)}</td>
                <td>${item.total.toFixed(2)}</td>
                <td><button class="btn btn-danger" onclick="removeItem(${idx})">Sil</button></td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById("grandTotal").textContent = grandTotal.toFixed(2);
    }

    function removeItem(index) {
        currentItems.splice(index, 1);
        renderItems();
    }

    function clearSale() {
        if (!confirm("Satışı temizlemek istiyor musunuz?")) return;
        currentItems = [];
        renderItems();
        document.getElementById("barcodeInput").value = "";
        document.getElementById("productNameSearch").value = "";
        document.getElementById("qtyInput").value = 1;
        document.getElementById("priceInput").value = 0;
        document.getElementById("kdvInput").value = 18;
        document.getElementById("cariSearch").value = "";
        document.getElementById("selectedCariId").value = "";
    }

    async function saveSale() {
        const cariId = document.getElementById("selectedCariId").value;
        if (!cariId) {
            alert("Müşteri (cari) seçmelisiniz.");
            return;
        }
        if (currentItems.length === 0) {
            alert("Listede ürün yok.");
            return;
        }

        try {
            const res = await apiPost("satis_yap.php", {
                cariId,
                items: currentItems
            });
            alert(res.message || "Satış kaydedildi.");

            currentItems = [];
            renderItems();
            document.getElementById("barcodeInput").value = "";
            document.getElementById("productNameSearch").value = "";
            document.getElementById("qtyInput").value = 1;
            document.getElementById("priceInput").value = 0;
            document.getElementById("kdvInput").value = 18;
            document.getElementById("cariSearch").value = "";
            document.getElementById("selectedCariId").value = "";
        } catch (e) {
            alert("Satış kaydedilemedi: " + e.message);
        }
    }
</script>
</body>
</html>

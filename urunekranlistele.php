<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ürünler / Stok Listesi</title>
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
            width: 1000px;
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
        .no-data { text-align: center; margin-top: 10px; color:#666; }
    </style>
</head>
<body>
<div class="container">
    <h2>Ürünler / Stok</h2>

    <button class="save-btn" onclick="window.location.href='urunler.php'">
        Yeni Ürün Ekle
    </button>

    <h3 style="margin-top:25px;">Stok Listesi</h3>

    <div class="form-group">
        <label for="searchName">Listeyi Ürün İsmi ile Ara</label>
        <input type="text" id="searchName" placeholder="Örn: Kalem">
    </div>

    <button class="excel-btn" onclick="excelIndir()">Excel'e Aktar</button>

    <table>
        <thead>
        <tr>
            <th>Ürün Adı</th>
            <th>Barkod</th>
            <th>Satış Fiyatı (₺)</th>
            <th>Alış (Geliş) Fiyatı (₺)</th>
            <th>Stok (Adet)</th>
            <th>İşlem</th>
        </tr>
        </thead>
        <tbody id="productTableBody"></tbody>
    </table>

    <div id="noDataMessage" class="no-data" style="display:none;">
        Kayıtlı ürün bulunamadı.
    </div>

    <button class="back-btn" onclick="window.location.href='anamenu.php'">Ana Menüye Dön</button>
</div>

<script>
    const API_BASE = "";
    let allProducts = [];

    async function apiPost(endpoint, bodyObj) {
        const res = await fetch(API_BASE + endpoint, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(bodyObj || {})
        });

        const text = await res.text();
        let data;

        try { data = JSON.parse(text); }
        catch {
            console.error("Geçersiz JSON:", text);
            throw new Error("Sunucu JSON döndüremedi");
        }

        if (!res.ok || data.success === false)
            throw new Error(data.message || "Sunucu hatası");

        return data;
    }

    async function apiGet(endpoint) {
        const res = await fetch(API_BASE + endpoint);
        const text = await res.text();

        if (!res.ok)
            throw new Error("Sunucu hatası");

        return JSON.parse(text);
    }

    async function getProductsServer() {
        const data = await apiGet("urun_liste.php");
        return data;
    }

    function guessSalePrice(p) {
        return Number(p.price ?? 0);
    }

    function guessCostPrice(p) {
        return Number(p.cost_price ?? 0);
    }

    async function renderProducts() {
        let products = [];

        try {
            products = await getProductsServer();
        } catch (e) {
            alert("Ürünler alınamadı: " + e.message);
            document.getElementById("noDataMessage").style.display = "block";
            return;
        }

        allProducts = products.map(p => ({
            ...p,
            price: Number(p.price ?? 0),
            cost_price: Number(p.cost_price ?? 0),
            stock: Number(p.stock ?? 0)
        }));

        cizProducts(allProducts);
    }

    function cizProducts(list) {
        const tbody = document.getElementById("productTableBody");
        const noData = document.getElementById("noDataMessage");

        tbody.innerHTML = "";

        if (!list || list.length === 0) {
            noData.style.display = "block";
            return;
        }

        noData.style.display = "none";

        list.forEach(p => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td><input class="small-input" type="text" id="name_${p.id}" value="${p.name}"></td>
                <td><input class="small-input" type="text" id="barcode_${p.id}" value="${p.barcode}"></td>
                <td><input class="small-input" type="number" id="price_${p.id}" step="0.01" value="${p.price}"></td>
                <td><input class="small-input" type="number" id="cost_${p.id}" step="0.01" value="${p.cost_price}"></td>
                <td><input class="small-input" type="number" id="stock_${p.id}" value="${p.stock}"></td>
                <td>
                    <button class="row-save-btn" onclick="saveProduct(${p.id})">Kaydet</button>
                    <button class="row-delete-btn" onclick="deleteProductUI(${p.id})">Sil</button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function saveProduct(id) {
        const name = document.getElementById("name_" + id).value.trim();
        const barcode = document.getElementById("barcode_" + id).value.trim();
        const price = Number(document.getElementById("price_" + id).value);
        const cost = Number(document.getElementById("cost_" + id).value);
        const stock = Number(document.getElementById("stock_" + id).value);

        if (!name) return alert("Ürün adı boş olamaz!");
        if (!barcode) return alert("Barkod boş olamaz!");

        try {
            await apiPost("urun_guncelle.php", {
                id,
                name,
                barcode,
                price,
                cost_price: cost,
                stock
            });
            alert("Ürün güncellendi!");
        } catch (e) {
            alert("Hata: " + e.message);
        }
    }

    async function deleteProductUI(id) {
        if (!confirm("Bu ürünü silmek istediğinize emin misiniz?")) return;

        try {
            await apiPost("urun_sil.php", { id });
            await renderProducts();
        } catch (e) {
            alert("Hata: " + e.message);
        }
    }

    function excelIndir() {
        window.location.href = "urunler_excel.php";
    }

    window.onload = function () {
        renderProducts();

        document.getElementById("searchName").addEventListener("input", function () {
            const q = this.value.trim().toLowerCase();

            if (!q) {
                cizProducts(allProducts);
                return;
            }

            const filtered = allProducts.filter(p =>
                (p.name || "").toLowerCase().includes(q)
            );

            cizProducts(filtered);
        });
    };
</script>
</body>
</html>

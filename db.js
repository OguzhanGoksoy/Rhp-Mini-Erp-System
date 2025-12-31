// db.js
const DB_KEYS = {
    PRODUCTS: "products",
    CARILER:  "cariler",
    SALES:    "sales"
};

// ---------- GENEL YARDIMCI ----------
function loadList(key) {
    return JSON.parse(localStorage.getItem(key) || "[]");
}

function saveList(key, list) {
    localStorage.setItem(key, JSON.stringify(list));
}

// ---------- ÜRÜN FONKSİYONLARI ----------
function getProducts() {
    return loadList(DB_KEYS.PRODUCTS);
}

function addProduct(product) {
    const list = getProducts();
    product.id = Date.now();  // otomatik id
    list.push(product);
    saveList(DB_KEYS.PRODUCTS, list);
    console.log("Ürün kaydedildi:", product);
}

function updateProduct(updatedProduct) {
    let list = getProducts();
    list = list.map(p => p.id === updatedProduct.id ? updatedProduct : p);
    saveList(DB_KEYS.PRODUCTS, list);
    console.log("Ürün güncellendi:", updatedProduct);
}

function deleteProduct(id) {
    let list = getProducts();
    list = list.filter(p => p.id !== id);
    saveList(DB_KEYS.PRODUCTS, list);
    console.log("Ürün silindi:", id);
}

// ---------- CARİ FONKSİYONLARI ----------
function getCariler() {
    return loadList(DB_KEYS.CARILER);
}

function addCari(cari) {
    const list = getCariler();
    cari.id = Date.now();
    list.push(cari);
    saveList(DB_KEYS.CARILER, list);
    console.log("Cari kaydedildi:", cari);
}

function updateCari(updatedCari) {
    let list = getCariler();
    list = list.map(c => c.id === updatedCari.id ? updatedCari : c);
    saveList(DB_KEYS.CARILER, list);
    console.log("Cari güncellendi:", updatedCari);
}

function deleteCari(id) {
    let list = getCariler();
    list = list.filter(c => c.id !== id);
    saveList(DB_KEYS.CARILER, list);
    console.log("Cari silindi:", id);
}

// ---------- SATIŞ FONKSİYONLARI ----------
function getSales() {
    return loadList(DB_KEYS.SALES);
}

function addSale(sale) {
    const list = getSales();
    sale.id = Date.now();
    list.push(sale);
    saveList(DB_KEYS.SALES, list);
    console.log("Satış kaydedildi:", sale);
}

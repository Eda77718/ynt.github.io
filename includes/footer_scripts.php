<?php
// Arama için tüm ürünleri çek
$all_products_search = [];
if (!empty($conn)) {
    $ap_res_search = $conn->query("SELECT id, name, url_slug, img, price, currency, description, sku, color, stock_total, min_satis_adeti, step FROM products WHERE is_active = 1 ORDER BY id DESC");
    while ($ap_search = $ap_res_search->fetch_assoc()) {
        $all_products_search[] = $ap_search;
    }
}
?>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script>
    // Global site data
    window.isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    window.csrfToken = '<?= get_csrf_token() ?>';
    window.usdRate = <?= (float)getUsdRate($conn) ?>;
    window.siteProducts = <?= json_encode($all_products_search, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    
    // Fallback synchronous update for the UI widget to guarantee it shows the rate
    if (window.usdRate > 0) {
        document.querySelectorAll('.usd-rate-display').forEach(el => {
            el.textContent = window.usdRate.toFixed(2) + ' TL';
        });
    }
</script>
<script src="assets/js/app.js?v=<?= time() ?>"></script>
<?php
// Footer kategorileri için tekrar çekmek gerekebilir veya global bir değişkenden alınabilir
// Şimdilik navbar.php içinde veya burada tekrar çekilebilir
?>

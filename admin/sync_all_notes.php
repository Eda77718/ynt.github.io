<?php
require_once __DIR__ . '/../core/config.php';
set_time_limit(0);

function get_html($url) {
    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: Mozilla/5.0\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    return @file_get_contents($url, false, $context);
}

function parse_printing_table_note($html) {
    $start_div = strpos($html, 'id="baskiFiyatlariGoster"');
    if ($start_div === false) return '';
    $section_html = substr($html, $start_div, 20000); 
    if (preg_match('/<p[^>]*class="[^"]*alert[^"]*"[^>]*>(.*?)<\/p>/is', $section_html, $note_m)) {
        return trim(strip_tags($note_m[1]));
    }
    return '';
}

// Load all categories from sitemap
$categories = file(__DIR__ . '/../scratch/sitemap_urls.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$updated = 0;

echo "Starting full crawl for printing notes...\n";

foreach ($categories as $cat_url) {
    $cat_html = get_html($cat_url);
    if (!$cat_html) continue;
    
    // Find subcategories or products
    preg_match_all('/<a[^>]+href="([^"]+)"[^>]+class="proimg"/i', $cat_html, $matches);
    $links = array_unique($matches[1]);
    
    foreach ($links as $link) {
        if (strpos($link, 'http') !== 0) $link = "https://www.yeninesilpromosyon.com.tr" . $link;
        
        $p_html = get_html($link);
        if (!$p_html) continue;
        
        // Extract SKU
        preg_match('/Ürün Kodu<\/td><td>([^<]+)<\/td>/i', $p_html, $sku_m);
        $sku = trim($sku_m[1] ?? '');
        if (empty($sku)) {
            preg_match('/<b>Ürün Kodu :<\/b>\s*<span>([^<]+)<\/span>/i', $p_html, $sku_m);
            $sku = trim($sku_m[1] ?? '');
        }
        if (empty($sku)) continue;
        
        // Check if SKU exists in our DB
        $stmt = $conn->prepare("SELECT id, printing_settings FROM products WHERE sku = ?");
        $stmt->bind_param("s", $sku);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $note = parse_printing_table_note($p_html);
            if (!empty($note)) {
                $settings = json_decode($row['printing_settings'], true);
                if (is_array($settings)) {
                    $settings['global_note'] = $note;
                    $new_json = json_encode($settings, JSON_UNESCAPED_UNICODE);
                    $upd = $conn->prepare("UPDATE products SET printing_settings = ? WHERE id = ?");
                    $upd->bind_param("si", $new_json, $row['id']);
                    $upd->execute();
                    echo "Updated SKU $sku with Note: $note\n";
                    $updated++;
                }
            }
        }
        usleep(10000); // 10ms
    }
}

echo "Total products updated with notes: $updated\n";

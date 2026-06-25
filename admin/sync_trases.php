<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
session_write_close(); // Prevent session locking for other pages
require_once __DIR__ . "/../core/config.php";

/**
 * YNTech Advanced Data Synchronizer
 * Syncs: Prices, Currencies, Trase Links, and Tiered Printing Prices
 */

set_time_limit(0);

function get_html($url) {
    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    return @file_get_contents($url, false, $context);
}

function parse_printing_table($html) {
    $types = [];
    $start_div = strpos($html, 'id="baskiFiyatlariGoster"');
    if ($start_div === false) return $types;
    $section_html = substr($html, $start_div, 20000); 
    
    preg_match_all('/<a[^>]+href="#([^"]+)"[^>]*>(.*?)<\/a>/i', $section_html, $tab_matches);
    if (empty($tab_matches[1])) return $types;
    foreach ($tab_matches[1] as $idx => $tab_id) {
        $type_name = trim(strip_tags($tab_matches[2][$idx]));
        if (in_array($type_name, ['Açıklama', 'İndir', 'Baskı Fiyatları', 'Özellikler', 'Koli Bilgileri'])) continue;
        $start_tag = 'id="' . $tab_id . '"';
        $start_pos = strpos($html, $start_tag);
        if ($start_pos === false) continue;
        $end_pos = strpos($html, '</div>', $start_pos);
        $tab_pane_html = substr($html, $start_pos, $end_pos - $start_pos);
        
        $type_note = '';
        if (preg_match('/<p[^>]*class="[^"]*alert[^"]*"[^>]*>(.*?)<\/p>/is', $tab_pane_html, $n_m)) {
            $type_note = trim(strip_tags($n_m[1]));
        }
        
        preg_match_all('/<tr>\s*<td>(.*?)<\/td>\s*<td>(.*?)<\/td>\s*<td>(.*?)<\/td>\s*<\/tr>/is', $tab_pane_html, $row_matches, PREG_SET_ORDER);
        $tiers = [];
        foreach ($row_matches as $row) {
            $label = trim(strip_tags($row[1]));
            $qty_str = trim(strip_tags($row[2]));
            $price_str = trim(strip_tags($row[3]));
            if ($label === 'Açıklama' || empty($label)) continue;
            $min = 1; $max = 9999;
            $qty_clean = str_replace(['`', "'"], "'", $qty_str);
            if (preg_match('/(\d+)\D+(\d+)/', $qty_clean, $q_m)) { $min = intval($q_m[1]); $max = intval($q_m[2]); }
            elseif (preg_match('/(\d+)\s*ve üstü/u', $qty_clean, $q_m)) { $min = intval($q_m[1]); $max = 9999; }
            $price_val = preg_replace('/[^0-9,.]/', '', $price_str);
            if (strpos($price_val, '.') !== false && strpos($price_val, ',') !== false) {
                $price = floatval(str_replace(['.', ','], ['', '.'], $price_val));
            } elseif (strpos($price_val, ',') !== false) {
                $price = floatval(str_replace(',', '.', $price_val));
            } else { $price = floatval($price_val); }
            $type = (strpos(strtolower($price_str), 'adet') !== false) ? 'unit' : 'fixed';
            $tiers[] = ['label' => $label, 'min' => $min, 'max' => $max, 'price' => $price, 'type' => $type];
            if (count($tiers) > 10) break; 
        }
        if (!empty($tiers)) {
            $types[$type_name] = ['enabled' => true, 'note' => $type_note, 'tiers' => $tiers];
        }
    }
    return $types;
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Advanced Sync | YNTech</title>";
echo "<style>
    body { background: #0f172a; color: #94a3b8; font-family: 'Inter', system-ui, sans-serif; padding: 40px; line-height: 1.6; font-size: 13px; margin: 0; }
    .container { max-width: 900px; margin: 0 auto; background: rgba(30, 41, 59, 0.5); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.05); border-radius: 32px; padding: 40px; box-shadow: 0 50px 100px -20px rgba(0,0,0,0.5); }
    .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 40px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 20px; }
    .title { color: #f8fafc; font-size: 20px; font-weight: 900; letter-spacing: -0.02em; }
    .badge { padding: 4px 12px; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border-radius: 100px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; }
    .log-item { margin-bottom: 8px; padding: 12px 20px; background: rgba(15, 23, 42, 0.3); border-radius: 16px; border-left: 4px solid #1e293b; transition: all 0.2s; }
    .log-item:hover { transform: translateX(5px); background: rgba(15, 23, 42, 0.5); }
    .success { border-left-color: #22c55e; }
    .info { border-left-color: #38bdf8; }
    .warning { border-left-color: #f59e0b; }
    .sku { font-weight: 900; color: #f8fafc; margin-right: 10px; }
    .status { font-weight: 800; text-transform: uppercase; font-size: 10px; padding: 2px 8px; border-radius: 4px; }
    .status-success { background: #22c55e20; color: #22c55e; }
    .status-warning { background: #f59e0b20; color: #f59e0b; }
    .details { color: #64748b; font-size: 11px; margin-top: 4px; }
    .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: space-between; }
    .btn { padding: 12px 24px; background: #38bdf8; color: #0f172a; text-decoration: none; border-radius: 12px; font-weight: 800; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; transition: all 0.2s; }
    .btn:hover { background: #7dd3fc; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(56, 189, 248, 0.2); }
    .progress-bar { height: 4px; background: #1e293b; border-radius: 2px; overflow: hidden; margin-bottom: 20px; }
    .progress-fill { height: 100%; background: #38bdf8; width: 0%; transition: width 0.3s; }
</style></head><body>";

echo "<div class='container'>";
echo "<div class='header'><div class='title'>YNTech Data Sync</div><div class='badge'>v2.0 Advanced</div></div>";

$main_url = "https://www.yeninesilpromosyon.com.tr/kategori/teknolojik-urunler-6.html";
$main_html = get_html($main_url);
if (!$main_html) die("Error fetching main page.</div></body></html>");

preg_match_all('/<a[^>]+href="([^"]+)"[^>]+class="proimg"/', $main_html, $sub_matches);
$sub_urls = array_unique($sub_matches[1]);

$total_updated = 0;
$total_products = 0;

foreach ($sub_urls as $sub_url) {
    if (strpos($sub_url, 'http') !== 0) $sub_url = "https://www.yeninesilpromosyon.com.tr" . $sub_url;
    $sub_html = get_html($sub_url);
    if (!$sub_html) continue;
    
    preg_match_all('/<a[^>]+href="([^"]+)"[^>]+class="proimg"/', $sub_html, $prod_matches);
    $product_urls = array_unique($prod_matches[1]);
    
    foreach ($product_urls as $p_url) {
        if (strpos($p_url, 'http') !== 0) $p_url = "https://www.yeninesilpromosyon.com.tr" . $p_url;
        $total_products++;
        $p_html = get_html($p_url);
        if (!$p_html) continue;
        
        preg_match('/Ürün Kodu<\/td><td>([^<]+)<\/td>/i', $p_html, $sku_m);
        $sku = trim($sku_m[1] ?? '');
        if (empty($sku)) {
            preg_match('/<b>Ürün Kodu :<\/b>\s*<span>([^<]+)<\/span>/i', $p_html, $sku_m);
            $sku = trim($sku_m[1] ?? '');
        }
        if (empty($sku)) continue;
        
        preg_match('/<a[^>]+href="([^"]+)"[^>]*>Trase İndir<\/a>/i', $p_html, $trase_m);
        $trase_link = trim($trase_m[1] ?? '');
        if (!empty($trase_link) && strpos($trase_link, 'http') !== 0) $trase_link = "https://www.yeninesilpromosyon.com.tr" . $trase_link;

        $printing_types = parse_printing_table($p_html);
        
        preg_match('/<span[^>]+class="price[^"]*"[^>]*>(.*?)<\/span>/is', $p_html, $price_m);
        $price_raw_str = trim(strip_tags($price_m[1] ?? ''));
        $price = 0; $currency = 'TL'; $is_quote_only = 0;
        if (stripos($price_raw_str, 'Fiyat Sorunuz') !== false || empty($price_raw_str)) {
            $is_quote_only = 1;
        } else {
            if (preg_match('/([0-9.,]+)\s*(USD|TL|\$|₺)/i', $price_raw_str, $p_match)) {
                $price_val = $p_match[1];
                if (strpos($price_val, '.') !== false && strpos($price_val, ',') !== false) $price = floatval(str_replace(['.', ','], ['', '.'], $price_val));
                elseif (strpos($price_val, ',') !== false) $price = floatval(str_replace(',', '.', $price_val));
                else $price = floatval($price_val);
                $curr_str = strtoupper($p_match[2]);
                $currency = ($curr_str === '$' || $curr_str === 'USD') ? 'USD' : 'TL';
            }
        }

        $updates = []; $params = []; $types_str = "";
        if (!empty($trase_link)) {
            $trase_dir = __DIR__ . '/../uploads/products/trase/';
            if (!is_dir($trase_dir)) @mkdir($trase_dir, 0777, true);
            
            $file_content = get_html($trase_link);
            if ($file_content) {
                $filename = basename(parse_url($trase_link, PHP_URL_PATH));
                if (empty($filename)) $filename = $sku . '_trase.pdf';
                $filename = preg_replace('/[^a-zA-Z0-9_.-]/', '', $filename);
                
                $local_path = $trase_dir . $filename;
                file_put_contents($local_path, $file_content);
                
                $db_path = 'uploads/products/trase/' . $filename;
                $updates[] = "trase_url = ?, trase_enabled = 1"; 
                $params[] = $db_path; 
            }
        }
        if (!empty($printing_types)) {
            $printing_json = json_encode(['enabled' => true, 'vat' => 20, 'min_qty' => 0, 'global_note' => '', 'types' => $printing_types], JSON_UNESCAPED_UNICODE);
            $updates[] = "printing_settings = ?"; $params[] = $printing_json;
            $types_str = implode(", ", array_keys($printing_types));
        }
        $updates[] = "price = ?, currency = ?, is_quote_only = ?";
        $params[] = $price; $params[] = $currency; $params[] = $is_quote_only;
        
        $sql = "UPDATE products SET " . implode(", ", $updates) . " WHERE sku = ?";
        $params[] = $sku;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat("s", count($params)), ...$params);
        $stmt->execute();
        
        $changed = ($stmt->affected_rows > 0);
        $log_class = $changed ? 'success' : 'info';
        $status_text = $changed ? 'Updated' : 'Sync';
        $status_class = $changed ? 'status-success' : '';
        
        echo "<div class='log-item $log_class'>";
        echo "<span class='sku'>$sku</span>";
        echo "<span class='status $status_class'>$status_text</span> ";
        echo "<b>$price $currency</b>";
        if ($is_quote_only) echo " [QUOTE]";
        if ($types_str) echo "<div class='details'>Baskı: $types_str</div>";
        echo "</div>";

        if ($changed) $total_updated++;
        if (ob_get_level() > 0) ob_flush();
        flush();
    }
}

echo "<div class='footer'>";
echo "<div>Total: <b>$total_products</b> | Updated: <b style='color:#22c55e'>$total_updated</b></div>";
echo "<a href='index.php?page=products' class='btn'>Back to Panel</a>";
echo "</div>";
echo "</div></body></html>";

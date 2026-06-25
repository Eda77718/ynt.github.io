<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
session_write_close(); // Prevent session locking

require_once "../core/config.php";

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 1;
$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
$skip_existing = isset($_GET['skip']) && $_GET['skip'] === 'true';

// Helper functions from sync_trases.php
function get_html($url) {
    $opts = ["http" => ["method" => "GET", "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36\r\n"]];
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
            if (strpos($price_val, '.') !== false && strpos($price_val, ',') !== false) $price = floatval(str_replace(['.', ','], ['', '.'], $price_val));
            elseif (strpos($price_val, ',') !== false) $price = floatval(str_replace(',', '.', $price_val));
            else $price = floatval($price_val);
            $type = (strpos(strtolower($price_str), 'adet') !== false) ? 'unit' : 'fixed';
            $tiers[] = ['label' => $label, 'min' => $min, 'max' => $max, 'price' => $price, 'type' => $type];
        }
        if (!empty($tiers)) $types[$type_name] = ['enabled' => true, 'note' => $type_note, 'tiers' => $tiers];
    }
    return $types;
}

// Fetch products from our DB
$where = $skip_existing ? "WHERE (trase_url IS NULL OR trase_url = '') AND (printing_settings IS NULL OR printing_settings = '')" : "";
$query = "SELECT id, sku, name FROM products $where LIMIT $limit OFFSET $offset";
$res = $conn->query($query);

$results = [];

while ($row = $res->fetch_assoc()) {
    $sku = $row['sku'];
    $pid = $row['id'];
    
    // Try to find the product URL on the supplier's search page
    $search_url = "https://www.yeninesilpromosyon.com.tr/arama?q=" . urlencode($sku);
    $search_html = get_html($search_url);
    
    $p_url = "";
    if ($search_html) {
        if (preg_match('/<a[^>]+href="([^"]+)"[^>]+class="proimg"/', $search_html, $m)) {
            $p_url = $m[1];
            if (strpos($p_url, 'http') !== 0) $p_url = "https://www.yeninesilpromosyon.com.tr" . $p_url;
        }
    }

    if (empty($p_url)) {
        $results[] = ['sku' => $sku, 'success' => false, 'status' => 'Hata', 'message' => 'Tedarikçi sayfasında ürün bulunamadı.'];
        continue;
    }

    $p_html = get_html($p_url);
    if (!$p_html) {
        $results[] = ['sku' => $sku, 'success' => false, 'status' => 'Hata', 'message' => 'Ürün sayfası yüklenemedi.'];
        continue;
    }

    // Parse data
    preg_match('/<a[^>]+href="([^"]+)"[^>]*>Trase İndir<\/a>/i', $p_html, $trase_m);
    $trase_link = trim($trase_m[1] ?? '');
    if (!empty($trase_link) && strpos($trase_link, 'http') !== 0) $trase_link = "https://www.yeninesilpromosyon.com.tr" . $trase_link;

    $printing_types = parse_printing_table($p_html);
    
    $updates = []; $params = []; $types_count = 0;
    
    if (!empty($trase_link)) {
        $trase_dir = __DIR__ . '/../uploads/products/trase/';
        if (!is_dir($trase_dir)) @mkdir($trase_dir, 0777, true);
        $file_content = get_html($trase_link);
        if ($file_content) {
            $filename = preg_replace('/[^a-zA-Z0-9_.-]/', '', basename(parse_url($trase_link, PHP_URL_PATH)) ?: ($sku . '_trase.pdf'));
            file_put_contents($trase_dir . $filename, $file_content);
            $updates[] = "trase_url = ?, trase_enabled = 1"; 
            $params[] = 'uploads/products/trase/' . $filename; 
        }
    }
    
    if (!empty($printing_types)) {
        $printing_json = json_encode(['enabled' => true, 'vat' => 20, 'min_qty' => 0, 'global_note' => '', 'types' => $printing_types], JSON_UNESCAPED_UNICODE);
        $updates[] = "printing_settings = ?"; $params[] = $printing_json;
        $types_count = count($printing_types);
    }
    
    if (!empty($updates)) {
        $sql = "UPDATE products SET " . implode(", ", $updates) . " WHERE id = ?";
        $params[] = $pid;
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(str_repeat("s", count($params)), ...$params);
        $stmt->execute();
        
        $results[] = ['sku' => $sku, 'success' => true, 'status' => 'Başarılı', 'message' => "Trase ve $types_count baskı türü güncellendi."];
    } else {
        $results[] = ['sku' => $sku, 'success' => true, 'status' => 'Bilgi', 'message' => 'Güncellenecek yeni veri bulunamadı.'];
    }
}

echo json_encode(['results' => $results]);
?>

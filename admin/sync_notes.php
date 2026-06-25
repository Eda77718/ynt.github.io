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

echo "Starting Sync Notes...\n";
$res = $conn->query("SELECT id, sku, printing_settings FROM products");

$updated = 0;
while ($row = $res->fetch_assoc()) {
    $id = $row['id'];
    $sku = $row['sku'];
    $settings_json = $row['printing_settings'];
    if (empty($settings_json)) continue;
    
    $settings = json_decode($settings_json, true);
    if (!is_array($settings)) continue;
    
    // Search for the product URL using SKU
    $search_url = "https://www.yeninesilpromosyon.com.tr/arama?q=" . urlencode($sku);
    $search_html = get_html($search_url);
    if (!$search_html) continue;
    
    if (preg_match('/<a[^>]+href="([^"]+)"[^>]*class="proimg"/i', $search_html, $m)) {
        $p_url = $m[1];
        if (strpos($p_url, 'http') !== 0) $p_url = "https://www.yeninesilpromosyon.com.tr" . $p_url;
        
        $p_html = get_html($p_url);
        if ($p_html) {
            $note = parse_printing_table_note($p_html);
            if (!empty($note)) {
                $settings['global_note'] = $note;
                $new_json = json_encode($settings, JSON_UNESCAPED_UNICODE);
                $stmt = $conn->prepare("UPDATE products SET printing_settings = ? WHERE id = ?");
                $stmt->bind_param("si", $new_json, $id);
                $stmt->execute();
                echo "Updated SKU $sku with Note: $note\n";
                $updated++;
            }
        }
    }
    usleep(100000); // 100ms
}

echo "Total products updated with specific notes: $updated\n";

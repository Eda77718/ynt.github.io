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

echo "Starting Fast Note Sync...\n";
$res = $conn->query("SELECT id, sku, url_slug, printing_settings FROM products");

$updated = 0;
while ($row = $res->fetch_assoc()) {
    $id = $row['id'];
    $sku = $row['sku'];
    $slug = $row['url_slug'];
    $settings_json = $row['printing_settings'];
    if (empty($settings_json)) continue;
    
    $settings = json_decode($settings_json, true);
    if (!is_array($settings)) continue;
    
    $p_url = "https://www.yeninesilpromosyon.com.tr/urun/$slug.html";
    $p_html = get_html($p_url);
    if (!$p_html) {
        // Fallback: Check if there's a gallery image we can trace the ID from? Or just skip.
        continue;
    }
    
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
    
    usleep(50000); // 50ms
}

echo "Total products updated with specific notes: $updated\n";

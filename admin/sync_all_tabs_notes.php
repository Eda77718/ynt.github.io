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

function parse_printing_table_per_tab($html) {
    $start_div = strpos($html, 'id="baskiFiyatlariGoster"');
    if ($start_div === false) return [];
    
    $section_html = substr($html, $start_div, 20000); 
    preg_match_all('/<a[^>]+href="#([^"]+)"[^>]*>(.*?)<\/a>/i', $section_html, $tab_matches);
    
    if (empty($tab_matches[1])) return [];
    
    $notes = [];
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
        
        $notes[$type_name] = $type_note;
    }
    
    return $notes;
}

$categories = file(__DIR__ . '/../scratch/sitemap_urls.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$updated = 0;

echo "Starting per-tab note sync...\n";

foreach ($categories as $cat_url) {
    $cat_html = get_html($cat_url);
    if (!$cat_html) continue;
    
    preg_match_all('/<a[^>]+href="([^"]+)"[^>]+class="proimg"/i', $cat_html, $matches);
    $links = array_unique($matches[1]);
    
    foreach ($links as $link) {
        if (strpos($link, 'http') !== 0) $link = "https://www.yeninesilpromosyon.com.tr" . $link;
        
        $p_html = get_html($link);
        if (!$p_html) continue;
        
        preg_match('/Ürün Kodu<\/td><td>([^<]+)<\/td>/i', $p_html, $sku_m);
        $sku = trim($sku_m[1] ?? '');
        if (empty($sku)) {
            preg_match('/<b>Ürün Kodu :<\/b>\s*<span>([^<]+)<\/span>/i', $p_html, $sku_m);
            $sku = trim($sku_m[1] ?? '');
        }
        if (empty($sku)) continue;
        
        $stmt = $conn->prepare("SELECT id, printing_settings FROM products WHERE sku = ?");
        $stmt->bind_param("s", $sku);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if ($row = $res->fetch_assoc()) {
            $per_tab_notes = parse_printing_table_per_tab($p_html);
            
            if (!empty($per_tab_notes)) {
                $settings = json_decode($row['printing_settings'], true);
                if (is_array($settings)) {
                    $changed = false;
                    
                    // Clear the global note we erroneously added earlier
                    if (isset($settings['global_note'])) {
                        $settings['global_note'] = '';
                        $changed = true;
                    }
                    
                    if (isset($settings['types'])) {
                        foreach ($per_tab_notes as $type_name => $note) {
                            if (isset($settings['types'][$type_name])) {
                                if (($settings['types'][$type_name]['note'] ?? '') !== $note) {
                                    $settings['types'][$type_name]['note'] = $note;
                                    $changed = true;
                                }
                            }
                        }
                    }
                    
                    if ($changed) {
                        $new_json = json_encode($settings, JSON_UNESCAPED_UNICODE);
                        $upd = $conn->prepare("UPDATE products SET printing_settings = ? WHERE id = ?");
                        $upd->bind_param("si", $new_json, $row['id']);
                        $upd->execute();
                        echo "Updated SKU $sku with per-tab notes.\n";
                        $updated++;
                    }
                }
            }
        }
        usleep(10000); // 10ms
    }
}

echo "Total products updated with per-tab notes: $updated\n";

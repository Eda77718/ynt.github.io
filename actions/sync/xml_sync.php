<?php
/**
 * YNTech - Smart XML Sync (V7 - Full Data & Trase URL)
 * Tedarikçi: Yeni Nesil Promosyon
 */

if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
require_once __DIR__ . "/../../core/config.php";
if (php_sapi_name() !== 'cli' && (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true)) {
    die("Yetkisiz erişim.");
}
header('Content-Type: text/html; charset=utf-8');
set_time_limit(0);

$local_upload_dir = "uploads/products/";
if (!is_dir($local_upload_dir)) mkdir($local_upload_dir, 0777, true);

echo "<h1>Genişletilmiş Veri Senkronizasyonu (V7) Başladı...</h1>";

$category_map = [
    'Usb Bellek' => 1,
    'Powerbank' => 2,
    'Powerbank Defter' => 18,
    'Akıllı Saatler' => 3,
    'Bluetooth Kulaklıklar' => 4,
    'Çoklu Şarj Kabloları' => 5,
    'Bluetooth Hoparlörler' => 6,
    'Wireless Şarj Cihazları' => 7
];

// REMOTE XML SOURCE
$remote_xml_url = "https://api.yeninesilpromosyon.com.tr/xml/index.php?type=urunler&imgUrl=1&kodgrupImg=1&trase=1&key=f358429506786aa4a58fd824243040f8";
$local_xml_file = "uploads/xml/source_data.xml";

if (!is_dir("uploads/xml")) mkdir("uploads/xml", 0777, true);

echo "<p>Güncel XML dosyası indiriliyor, lütfen bekleyin...</p>";
ob_flush(); flush();

$xml_data = @file_get_contents($remote_xml_url);
if ($xml_data) {
    file_put_contents($local_xml_file, $xml_data);
    echo "<p style='color:green'>XML başarıyla indirildi. İşlem başlıyor...</p>";
} else {
    if (!file_exists($local_xml_file)) {
        die("<h3 style='color:red'>HATA: XML indirilemedi ve yerel yedek bulunamadı!</h3>");
    }
    echo "<p style='color:orange'>UYARI: XML indirilemedi, eski yerel sürüm kullanılıyor.</p>";
}

$xml_content = @file_get_contents($local_xml_file);
$xml = @simplexml_load_string($xml_content);

function cacheFileLocally($remote_url, $sku, $suffix = "", $type = "img") {
    global $local_upload_dir;
    if (empty($remote_url)) return "";
    
    $ext = pathinfo(parse_url($remote_url, PHP_URL_PATH), PATHINFO_EXTENSION);
    if(empty($ext)) $ext = ($type == "img" ? "jpg" : "pdf");
    
    $clean_sku = preg_replace('/[^a-zA-Z0-9]/', '-', $sku);
    $subfolder = ($type == "img" ? "images/" : "trase/");
    $final_dir = $local_upload_dir . $subfolder;
    if (!is_dir($final_dir)) mkdir($final_dir, 0777, true);

    $local_path = $final_dir . $clean_sku . ($suffix ? "-$suffix" : "") . "." . $ext;
    
    // Zaten varsa ve boyutu anlamlıysa indirme
    if (file_exists($local_path) && filesize($local_path) > 1000) return $local_path;
    
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $data = @file_get_contents($remote_url, false, $ctx);
    if ($data) { 
        file_put_contents($local_path, $data); 
        return $local_path; 
    }
    return $remote_url;
}

$update_count = 0; $insert_count = 0;

foreach ($xml->urunler as $item) {
    $xml_cat = trim((string)$item->kategori);
    $sku = trim((string)$item->kod);
    $clean_name = preg_replace('/^\d+(-[0-9A-Z]+)?\s+/', '', (string)$item->baslik);
    
    // Check if product exists first
    $stmt = $conn->prepare("SELECT id, category_id FROM products WHERE sku = ? LIMIT 1");
    $stmt->bind_param("s", $sku); $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    // If it doesn't exist, and the category is not mapped, skip inserting
    if (!$product && !isset($category_map[$xml_cat])) {
        continue;
    }
    
    $local_cat_id = $product ? $product['category_id'] : $category_map[$xml_cat];
    
    // YENİ: Trase linki yerel olarak indiriliyor
    $remote_trase = (string)$item->trase;
    $local_trase_path = "";
    if(!empty($remote_trase)) {
        $local_trase_path = cacheFileLocally($remote_trase, $sku, "trase", "doc");
    }
    
    $remote_img = (string)$item->resim1;
    $local_img_path = cacheFileLocally($remote_img, $sku, "main", "img");

    $price_usd = (float)str_replace(',', '.', (string)$item->dolar_fiyat);
    $price_tl = (float)str_replace(',', '.', (string)$item->fiyat);
    $final_price = ($price_usd > 0) ? $price_usd : $price_tl;
    $currency = ($price_usd > 0) ? "USD" : "TL";
    $stock = (int)$item->stok;
    $desc = (string)$item->aciklama;
    $gc = trim((string)$item->kodgrup);
    $c = trim((string)$item->renk);
    $oos = ($stock <= 0 ? 1 : 0);

    if ($product) {
        $pid = $product['id'];
        $up = $conn->prepare("UPDATE products SET name=?, price=?, currency=?, stock_total=?, img=?, description=?, is_out_of_stock=?, category_id=?, group_code=?, color=?, trase_url=? WHERE id=?");
        $up->bind_param("sssisssisssi", $clean_name, $final_price, $currency, $stock, $local_img_path, $desc, $oos, $local_cat_id, $gc, $c, $local_trase_path, $pid);
        if($up->execute()) $update_count++;
    } else {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $clean_name))) . '-' . strtolower($sku);
        $ins = $conn->prepare("INSERT INTO products (category_id, name, url_slug, description, img, price, currency, stock_total, is_active, sku, is_out_of_stock, group_code, color, trase_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)");
        $ins->bind_param("issssssisissss", $local_cat_id, $clean_name, $slug, $desc, $local_img_path, $final_price, $currency, $stock, $sku, $oos, $gc, $c, $local_trase_path);
        if($ins->execute()) {
            $pid = $conn->insert_id;
            $insert_count++;
        }
    }

    if ($pid > 0) {
        $conn->query("DELETE FROM product_images WHERE product_id = $pid");
        for ($i = 1; $i <= 5; $i++) {
            $tag = "resim" . $i; $url = (string)$item->$tag;
            if (!empty($url)) {
                $gal_path = cacheFileLocally($url, $sku, "gal-$i", "img");
                $conn->query("INSERT INTO product_images (product_id, image_path, sort_order) VALUES ($pid, '$gal_path', $i)");
            }
        }
    }
}

// Siteyi Yenile
require_once __DIR__ . "/generate_cats.php";

$report = [
    "status" => "success",
    "updated" => $update_count,
    "inserted" => $insert_count,
    "time" => date('H:i:s')
];

if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json');
    echo json_encode($report);
    exit;
}

echo "<h3>Senkronizasyon Raporu:</h3>";
echo "<ul>";
echo "<li>Toplam Güncellenen (Var Olan) Ürün: <b>$update_count</b></li>";
echo "<li>Toplam Eklenen (Yeni) Ürün: <b>$insert_count</b></li>";
echo "</ul>";
echo "<h3>Senkronizasyon (V7) Başarıyla Tamamlandı!</h3>";
?>

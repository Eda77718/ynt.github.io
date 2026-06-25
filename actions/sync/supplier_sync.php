<?php
/**
 * YNTech - Tedarikçi Stok & Fiyat Güncelleme Botu (Sadece Mevcut Ürünler)
 */

if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
require_once __DIR__ . "/../../core/config.php";
if (php_sapi_name() !== 'cli' && (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true)) {
    die("Yetkisiz erişim.");
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

class SupplierPriceStockSync {
    private $db;
    private $baseUrl = "https://www.yeninesilpromosyon.com.tr";
    private $uploadPath = "uploads/";

    public function __construct($db) {
        $this->db = $db;
    }

    // Görseli küçültüp optimize ederek kaydetme
    private function resizeAndSaveImage($sourcePath, $destPath, $maxWidth = 800, $quality = 80) {
        list($width, $height, $type) = getimagesize($sourcePath);
        $ratio = $width / $height;
        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = $maxWidth / $ratio;
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        if (!extension_loaded('gd')) return copy($sourcePath, $destPath);

        $img = null;
        switch ($type) {
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($sourcePath); break;
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng($sourcePath);  break;
            case IMAGETYPE_WEBP: $img = @imagecreatefromwebp($sourcePath); break;
        }
        if (!$img) return copy($sourcePath, $destPath);

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_WEBP) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $res = imagejpeg($resized, $destPath, $quality);
        imagedestroy($img);
        imagedestroy($resized);
        return $res;
    }

    // Görseli indirip kaydetme
    private function downloadImage($url, $sku) {
        if (empty($url)) return "assets/img/no-image.png";
        
        $tempPath = "uploads/temp_" . md5($url);
        $fileName = $this->slugify($sku) . "_" . time() . ".jpg";
        $savePath = $this->uploadPath . $fileName;

        // Geçici olarak indir
        $ch = curl_init($url);
        $fp = fopen($tempPath, 'wb');
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_exec($ch);
        curl_close($ch);
        fclose($fp);

        // Küçült ve kaydet
        $this->resizeAndSaveImage($tempPath, $savePath);
        @unlink($tempPath);

        return "uploads/" . $fileName;
    }

    private function slugify($text) {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        return strtolower(trim($text, '-'));
    }

    private function fetchHtml($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko)');
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $html = curl_exec($ch);
        curl_close($ch);
        return $html;
    }

    public function getProductLinks($categoryUrl) {
        $html = $this->fetchHtml($categoryUrl);
        if (!$html) return [];
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new DOMXPath($dom);
        $links = [];
        $nodes = $xpath->query("//a[contains(@class, 'proimg')]");
        foreach ($nodes as $node) {
            $href = $node->getAttribute('href');
            if (strpos($href, 'http') === false) $href = $this->baseUrl . (strpos($href, '/') === 0 ? '' : '/') . $href;
            
            if (strpos($href, 'urun/') !== false) {
                $links[] = $href;
            } elseif (strpos($href, 'kategori/') !== false) {
                // Alt kategorileri de tara
                $sub = $this->fetchHtml($href);
                if($sub){
                    $sdom = new DOMDocument();
                    @$sdom->loadHTML('<?xml encoding="UTF-8">' . $sub);
                    $sxp = new DOMXPath($sdom);
                    $snodes = $sxp->query("//a[contains(@class, 'proimg')]");
                    foreach($snodes as $sn){
                        $shref = $sn->getAttribute('href');
                        if (strpos($shref, 'urun/') !== false) {
                            if (strpos($shref, 'http') === false) $shref = $this->baseUrl . (strpos($shref, '/') === 0 ? '' : '/') . $shref;
                            $links[] = $shref;
                        }
                    }
                }
            }
        }
        return array_unique($links);
    }

    public function syncProduct($url) {
        $html = $this->fetchHtml($url);
        if (!$html) return null;

        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new DOMXPath($dom);

        $data = ['sku' => '', 'stock' => 0, 'price' => '0', 'currency' => 'TL'];

        // SKU (Ürün Kodu)
        $skuNode = $xpath->query("//td[contains(text(), 'Ürün Kodu')]/following-sibling::td[1]");
        if ($skuNode->length > 0) $data['sku'] = trim($skuNode->item(0)->nodeValue);

        // Stok
        $stockNode = $xpath->query("//td[contains(text(), 'Toplam Stok')]/following-sibling::td[1]");
        if ($stockNode->length > 0) $data['stock'] = (int)str_replace(['.', ','], ['', ''], $stockNode->item(0)->nodeValue);

        // Fiyat
        $bodyText = $dom->textContent;
        if (preg_match('/([\d\.,]+)\s*(USD|TL|EUR)\s*\+/i', $bodyText, $matches)) {
            $data['price'] = str_replace(',', '.', str_replace('.', '', $matches[1]));
            $data['currency'] = strtoupper($matches[2]);
        }

        if (empty($data['sku'])) return "SKU BULUNAMADI";

        // Kontrol ve Güncelleme
        $check = $this->db->prepare("SELECT id FROM products WHERE sku = ?");
        $check->bind_param("s", $data['sku']);
        $check->execute();
        $res = $check->get_result();

        if ($row = $res->fetch_assoc()) {
            $stmt = $this->db->prepare("UPDATE products SET stock_total = ?, price = ?, currency = ? WHERE id = ?");
            $stmt->bind_param("issi", $data['stock'], $data['price'], $data['currency'], $row['id']);
            $stmt->execute();
            return "GÜNCELLENDİ (Stok: {$data['stock']}, Fiyat: {$data['price']} {$data['currency']})";
        } else {
            return "Atlandı (Kayıtlı SKU bulunamadı: {$data['sku']})";
        }
    }
}

$sync = new SupplierPriceStockSync($conn);
$targetCategory = "https://www.yeninesilpromosyon.com.tr/kategori/teknolojik-urunler-6.html";

echo "<h3>Stok ve Fiyat Senkronizasyonu Başladı...</h3><pre>";
$links = $sync->getProductLinks($targetCategory);
echo "Tedarikçide taranacak toplam ürün: " . count($links) . "\n\n";

foreach ($links as $index => $link) {
    echo ($index + 1) . ". $link ... ";
    $status = $sync->syncProduct($link);
    echo "<b>$status</b>\n";
    usleep(150000); // 0.15 sn bekleme
}

require_once __DIR__ . "/generate_cats.php";
echo "\nİşlem Tamamlandı.</pre>";

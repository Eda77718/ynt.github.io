<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name("YNTECH_ADMIN_SESSION");
    session_start();
}
error_reporting(1);

// Auth kontrolü
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once "../core/config.php";
require_once "../includes/admin_auth.php";
AdminAuth::check();

use YNTech\Models\Product;
use YNTech\Models\Order;
use YNTech\Models\Cart;
use YNTech\Models\User;
use YNTech\Models\Category;
use YNTech\Models\Slider;
use YNTech\Models\Setting;


$action = isset($_GET['action']) ? $_GET['action'] : '';

// Global CSRF Protection for all Admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        die("Security Error: Invalid CSRF Token.");
    }
} else {
    // List of sensitive GET actions that require CSRF
    $sensitive_get_actions = [
        'toggle_product_status', 'delete_product', 'delete_product_image', 'set_cover_image',
        'toggle_slider_status', 'delete_slider', 'delete_category',
        'toggle_user_verification', 'delete_user', 'delete_newsletter',
        'delete_log', 'clear_cache', 'backup_db', 'mark_message_read',
        'delete_admin', 'delete_message', 'delete_backup', 'delete_subscriber',
        'create_backup', 'update_order_status', 'clear_currency_cache', 'clear_rate_limit_logs'
    ];
    if (in_array($action, $sensitive_get_actions)) {
        if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
            die("Security Error: Invalid CSRF Token for sensitive action.");
        }
    }
}

// RBAC Enforcement for sensitive actions
$perm_map = [
    'update_about_settings' => 'settings_manage',
    'delete_user'           => 'user_manage',
    'verify_user'           => 'user_manage',
    'delete_newsletter'     => 'user_manage',
    'update_usd_rate'       => 'settings_manage',
    'delete_log'            => 'auth_manage',
    'clear_cache'           => 'settings_manage',
    'backup_db'             => 'auth_manage',
    'delete_product'        => 'product_delete',
    'add_product'           => 'product_edit',
    'edit_product'          => 'product_edit',
    'delete_category'       => 'category_manage',
    'add_category'          => 'category_manage',
    'edit_category'         => 'category_manage'
];

if (isset($perm_map[$action])) {
    AdminAuth::require($perm_map[$action]);
}

// Ortak: DB işlemi bittikten sonra siteyi yeniden oluştur
function regenerate_site() {
    $script = __DIR__ . '/../actions/sync/generate_cats.php';
    
    // Windows XAMPP environments often need the full PHP path
    $phpPaths = [
        'C:/xampp/php/php.exe',
        'C:/php/php.exe',
        'php'
    ];
    
    $output = "";
    foreach ($phpPaths as $php) {
        $cmd = escapeshellcmd($php) . ' ' . escapeshellarg($script) . ' 2>&1';
        $output = shell_exec($cmd);
        if (strpos($output, 'generated successfully') !== false) {
            return $output;
        }
    }
    return $output;
}

// Slug oluşturucu
function slugify($text) {
    $tr = ['ş','Ş','ı','I','İ','ğ','Ğ','ü','Ü','ö','Ö','Ç','ç',' '];
    $eng = ['s','s','i','i','i','g','g','u','u','o','o','c','c','-'];
    $text = str_replace($tr, $eng, $text);
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text), '-'));
}

// Image Resizing Helper
function resizeAndSaveImage($sourcePath, $destPath, $maxWidth = 1200, $maxHeight = 1200, $quality = 85) {
    list($width, $height, $type) = getimagesize($sourcePath);
    
    // Determine target dimensions maintaining aspect ratio
    $ratio = $width / $height;
    if ($width > $maxWidth || $height > $maxHeight) {
        if ($maxWidth / $maxHeight > $ratio) {
            $maxWidth = $maxHeight * $ratio;
        } else {
            $maxHeight = $maxWidth / $ratio;
        }
    } else {
        $maxWidth = $width;
        $maxHeight = $height;
    }

    if (!extension_loaded('gd')) {
        return move_uploaded_file($sourcePath, $destPath);
    }

    $img = null;
    switch ($type) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($sourcePath); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($sourcePath);  break;
        case IMAGETYPE_GIF:  $img = @imagecreatefromgif($sourcePath);  break;
        case IMAGETYPE_WEBP: $img = @imagecreatefromwebp($sourcePath); break;
    }

    if (!$img) return move_uploaded_file($sourcePath, $destPath);

    $resized = imagecreatetruecolor($maxWidth, $maxHeight);
    
    // Transparency handle for PNG/WEBP
    if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_WEBP || $type == IMAGETYPE_GIF) {
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
        imagefilledrectangle($resized, 0, 0, $maxWidth, $maxHeight, $transparent);
    }

    imagecopyresampled($resized, $img, 0, 0, 0, 0, $maxWidth, $maxHeight, $width, $height);

    $success = false;
    switch ($type) {
        case IMAGETYPE_JPEG: $success = imagejpeg($resized, $destPath, $quality); break;
        case IMAGETYPE_PNG:  $success = imagepng($resized, $destPath, (int)(9 - ($quality/11))); break;
        case IMAGETYPE_GIF:  $success = imagegif($resized, $destPath); break;
        case IMAGETYPE_WEBP: $success = imagewebp($resized, $destPath, $quality); break;
    }

    imagedestroy($img);
    imagedestroy($resized);
    return $success;
}

// Dosya Yükleme Fonksiyonu (Tekil)
function handleImageUpload($fileField, $currentImg = '', $maxWidth = 1200, $maxHeight = 1200) {
    if (isset($_FILES[$fileField]) && $_FILES[$fileField]['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileTmpPath = $_FILES[$fileField]['tmp_name'];
        $fileName = $_FILES[$fileField]['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;

            if (resizeAndSaveImage($fileTmpPath, $destPath, $maxWidth, $maxHeight)) {
                if ($currentImg && strpos($currentImg, 'uploads/') === 0 && file_exists('../' . $currentImg)) {
                    @unlink('../' . $currentImg);
                }
                return 'uploads/' . $newFileName;
            }
        }
    }
    return $currentImg;
}

// Çoklu Dosya Yükleme Fonksiyonu
function handleMultipleUpload($fileField, $maxWidth = 1200, $maxHeight = 1200) {
    $paths = [];
    if (isset($_FILES[$fileField]) && is_array($_FILES[$fileField]['name'])) {
        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        foreach ($_FILES[$fileField]['name'] as $key => $val) {
            if ($_FILES[$fileField]['error'][$key] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES[$fileField]['tmp_name'][$key];
                $fileName = $_FILES[$fileField]['name'][$key];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    $newFileName = md5(time() . $fileName . $key) . '.' . $fileExtension;
                    $destPath = $uploadDir . $newFileName;

                    if (resizeAndSaveImage($fileTmpPath, $destPath, $maxWidth, $maxHeight)) {
                        $paths[] = 'uploads/' . $newFileName;
                    }
                }
            }
        }
    }
    return $paths;
}

function handleTraseUpload($inputName, $oldPath = '') {
    if (isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES[$inputName]['tmp_name'];
        $fileName = $_FILES[$inputName]['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'ai', 'cdr', 'psd', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'svg', 'eps'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            $uploadDir = '../uploads/products/trase/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $newFileName = time() . '_' . preg_replace('/[^a-z0-9]/', '-', strtolower(pathinfo($fileName, PATHINFO_FILENAME))) . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                if ($oldPath && strpos($oldPath, 'uploads/products/trase/') !== false && file_exists('../' . $oldPath)) {
                    @unlink('../' . $oldPath);
                }
                return 'uploads/products/trase/' . $newFileName;
            }
        }
    }
    return $oldPath;
}

// move_uploaded_file wrapper (not used by resizeAndSaveImage but kept for reference)
function move_uploaded_at_box($tmp, $dest) {
    return move_uploaded_file($tmp, $dest);
}

function ensureSliderTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS slider_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slider_type VARCHAR(20) NOT NULL DEFAULT 'main',
        title VARCHAR(255) NOT NULL,
        subtitle TEXT NULL,
        image_path VARCHAR(500) NOT NULL,
        button_text VARCHAR(120) NULL,
        button_link VARCHAR(255) NULL,
        badge_text VARCHAR(120) NULL,
        badge_class VARCHAR(120) NULL,
        sort_order INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_slider_type_active_sort (slider_type, is_active, sort_order, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $conn->query($sql);
}

ensureSliderTable($conn);


// ----------------------------------------------------------------
// 1. ÜRÜN EKLE
// ----------------------------------------------------------------
if ($action == 'add_product' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn->begin_transaction();
    try {
        $productModel = new Product($conn);

        $name = trim($_POST['name']);
        $sku  = trim($_POST['sku']);
        $group_code = trim($_POST['group_code']);
        
        if ($group_code === $sku) {
            throw new Exception("Hata: Kodgrup ile SKU (Ürün Kodu) aynı olamaz.");
        }

        $uploaded_images = handleMultipleUpload('img_files');
        
        // Baskı Ayarlarını Topla
        $print_settings = [
            'enabled' => isset($_POST['print_enabled_global']),
            'vat'     => intval($_POST['print_vat'] ?? 20),
            'min_qty' => intval($_POST['print_min_qty'] ?? 0),
            'global_note' => trim($_POST['print_global_note'] ?? ''),
            'types'   => []
        ];
        if (isset($_POST['print_type_name'])) {
            foreach ($_POST['print_type_name'] as $idx => $t_name) {
                $t_name = trim($t_name);
                if (empty($t_name)) continue;
                $tiers = [];
                if (isset($_POST['tier_label'][$idx])) {
                    foreach ($_POST['tier_label'][$idx] as $t_idx => $label) {
                        $tiers[] = [
                            'label' => trim($label),
                            'min'   => intval($_POST['tier_min'][$idx][$t_idx]),
                            'max'   => intval($_POST['tier_max'][$idx][$t_idx]),
                            'price' => floatval($_POST['tier_price'][$idx][$t_idx]),
                            'type'  => $_POST['tier_type'][$idx][$t_idx]
                        ];
                    }
                }
                $print_settings['types'][$t_name] = [
                    'enabled' => isset($_POST['print_type_enabled'][$idx]),
                    'note'    => trim($_POST['print_type_note'][$idx] ?? ''),
                    'tiers'   => $tiers
                ];
            }
        }

        $trase_url = handleTraseUpload('trase_file');
        if (empty($trase_url) && !empty($_POST['trase_url_manual'])) $trase_url = trim($_POST['trase_url_manual']);

        $data = [
            'category_id' => intval($_POST['category_id']),
            'name' => $name,
            'group_code' => $group_code,
            'url_slug' => slugify($name),
            'sku' => $sku,
            'description' => trim($_POST['description'] ?? ''),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'meta_keywords' => trim($_POST['meta_keywords'] ?? ''),
            'price' => str_replace(',', '.', trim($_POST['price'])),
            'currency' => $_POST['currency'] ?? 'TL',
            'img' => !empty($uploaded_images) ? $uploaded_images[0] : '',
            'color' => trim($_POST['color'] ?? 'Standart'),
            'dimensions' => trim($_POST['dimensions'] ?? 'Standart'),
            'stock_total' => intval($_POST['stock_total']),
            'is_active' => intval($_POST['is_active'] ?? 1),
            'min_satis_adeti' => max(1, intval($_POST['min_satis_adeti'] ?? 1)),
            'step' => max(1, intval($_POST['step'] ?? 1)),
            'color_type' => $_POST['color_type'] ?? 'none',
            'color_hex' => $_POST['color_hex'] ?? null,
            'color_swatch' => handleImageUpload('color_swatch_file'),
            'is_quote_only' => intval($_POST['is_quote_only'] ?? 0),
            'is_out_of_stock' => intval($_POST['is_out_of_stock'] ?? 0),
            'tax_rate' => intval($_POST['tax_rate'] ?? 20),
            'printing_settings' => json_encode($print_settings, JSON_UNESCAPED_UNICODE),
            'trase_url' => $trase_url,
            'trase_enabled' => intval($_POST['trase_enabled'] ?? 0)
        ];

        $productId = $productModel->create($data);
        if ($productId) {
            foreach ($uploaded_images as $index => $path) {
                $productModel->addImage($productId, $path, $index);
            }
            $conn->commit();
            regenerate_site();
            add_activity_log($conn, "Yeni Ürün Eklendi", "Ürün: $name (SKU: $sku)");
            header("Location: index.php?page=products&status=added");
            exit;
        } else {
            throw new Exception("Ürün kaydedilemedi.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        die("Hata: " . $e->getMessage());
    }
}

// ----------------------------------------------------------------
// 1.5. ÜRÜN DÜZENLE
// ----------------------------------------------------------------
if ($action == 'edit_product' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $conn->begin_transaction();
    try {
        $productModel = new Product($conn);
        $id = intval($_POST['id']);
        
        $name = trim($_POST['name']);
        $sku  = trim($_POST['sku']);
        $group_code = trim($_POST['group_code'] ?? '');
        if ($group_code === $sku) throw new Exception("Hata: Kodgrup ile SKU aynı olamaz.");

        $uploaded_images = handleMultipleUpload('img_files');
        $current_img_val = $_POST['current_img'] ?? '';
        
        $print_settings = [
            'enabled' => isset($_POST['print_enabled_global']),
            'vat'     => intval($_POST['print_vat'] ?? 20),
            'min_qty' => intval($_POST['print_min_qty'] ?? 0),
            'global_note' => trim($_POST['print_global_note'] ?? ''),
            'types'   => []
        ];
        if (isset($_POST['print_type_name'])) {
            foreach ($_POST['print_type_name'] as $idx => $t_name) {
                $t_name = trim($t_name);
                if (empty($t_name)) continue;
                $tiers = [];
                if (isset($_POST['tier_label'][$idx])) {
                    foreach ($_POST['tier_label'][$idx] as $t_idx => $label) {
                        $tiers[] = [
                            'label' => trim($label),
                            'min'   => intval($_POST['tier_min'][$idx][$t_idx]),
                            'max'   => intval($_POST['tier_max'][$idx][$t_idx]),
                            'price' => floatval($_POST['tier_price'][$idx][$t_idx]),
                            'type'  => $_POST['tier_type'][$idx][$t_idx]
                        ];
                    }
                }
                $print_settings['types'][$t_name] = [
                    'enabled' => isset($_POST['print_type_enabled'][$idx]),
                    'note'    => trim($_POST['print_type_note'][$idx] ?? ''),
                    'tiers'   => $tiers
                ];
            }
        }

        $stmt_trase = $conn->prepare("SELECT trase_url FROM products WHERE id = ?");
        $stmt_trase->bind_param("i", $id);
        $stmt_trase->execute();
        $current_trase = ($tr_res = $stmt_trase->get_result()->fetch_assoc()) ? $tr_res['trase_url'] : '';
        $trase_url = handleTraseUpload('trase_file', $current_trase);
        if (empty($trase_url) && !empty($_POST['trase_url_manual'])) $trase_url = trim($_POST['trase_url_manual']);

        $data = [
            'category_id' => intval($_POST['category_id']),
            'name' => $name,
            'group_code' => $group_code,
            'url_slug' => slugify($name),
            'sku' => $sku,
            'description' => trim($_POST['description'] ?? ''),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'meta_keywords' => trim($_POST['meta_keywords'] ?? ''),
            'price' => str_replace(',', '.', trim($_POST['price'])),
            'currency' => $_POST['currency'] ?? 'TL',
            'img' => (!empty($uploaded_images) && empty($current_img_val)) ? $uploaded_images[0] : $current_img_val,
            'color' => trim($_POST['color'] ?? 'Standart'),
            'dimensions' => trim($_POST['dimensions'] ?? 'Standart'),
            'stock_total' => intval($_POST['stock_total']),
            'is_active' => intval($_POST['is_active'] ?? 1),
            'min_satis_adeti' => max(1, intval($_POST['min_satis_adeti'] ?? 1)),
            'step' => max(1, intval($_POST['step'] ?? 1)),
            'color_type' => $_POST['color_type'] ?? 'none',
            'color_hex' => $_POST['color_hex'] ?? null,
            'is_quote_only' => intval($_POST['is_quote_only'] ?? 0),
            'is_out_of_stock' => intval($_POST['is_out_of_stock'] ?? 0),
            'tax_rate' => intval($_POST['tax_rate'] ?? 20),
            'printing_settings' => json_encode($print_settings, JSON_UNESCAPED_UNICODE),
            'trase_url' => $trase_url,
            'trase_enabled' => intval($_POST['trase_enabled'] ?? 0)
        ];

        if ($productModel->update($id, $data)) {
            if (!empty($uploaded_images)) {
                $stmt_max = $conn->prepare("SELECT MAX(sort_order) as m FROM product_images WHERE product_id = ?");
                $stmt_max->bind_param("i", $id);
                $stmt_max->execute();
                $max_o = (int) ($stmt_max->get_result()->fetch_assoc()['m'] ?? 0);
                foreach ($uploaded_images as $i => $path) {
                    $productModel->addImage($id, $path, $max_o + $i + 1);
                }
            }
            $conn->commit();
            regenerate_site();
            add_activity_log($conn, "Ürün Güncellendi", "Ürün: $name (ID: $id)");
            header("Location: index.php?page=products&status=updated");
            exit;
        } else {
            throw new Exception("Ürün güncellenemedi.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        die("Hata: " . $e->getMessage());
    }
}

// ----------------------------------------------------------------
// 2. ÜRÜN DURUMU DEĞİŞTİR (TOGGLE)
// ----------------------------------------------------------------
if ($action == 'toggle_product_status' && isset($_GET['id'])) {
    $productModel = new Product($conn);
    $id = intval($_GET['id']);
    
    if ($productModel->toggleStatus($id)) {
        add_activity_log($conn, "Ürün Durumu Değiştirildi", "Ürün ID: $id");
        regenerate_site();
        
        if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            $p = $productModel->findById($id);
            apiResponse(true, ['is_active' => (int)$p['is_active']]);
        }
        header("Location: index.php?page=products&status=updated");
        exit;
    }
}

// ----------------------------------------------------------------
// 2.5. ÜRÜN SİL (TAMAMEN)
// ----------------------------------------------------------------
if ($action == 'delete_product' && isset($_GET['id'])) {
    $productModel = new Product($conn);
    $id = intval($_GET['id']);
    
    if ($productModel->delete($id)) {
        add_activity_log($conn, "Ürün Silindi", "Ürün ID: $id");
        regenerate_site();
        header("Location: index.php?page=products&status=deleted");
        exit;
    }
}

// ----------------------------------------------------------------
// 2.5. ÜRÜN RESMİ SİL (GALERİDEN)
// ----------------------------------------------------------------
if ($action == 'set_cover_image' && isset($_GET['image_id']) && isset($_GET['product_id'])) {
    $img_id = intval($_GET['image_id']);
    $pid    = intval($_GET['product_id']);
    
    $stmt_img = $conn->prepare("SELECT image_path FROM product_images WHERE id = ? AND product_id = ?");
    $stmt_img->bind_param("ii", $img_id, $pid);
    $stmt_img->execute();
    if ($row = $stmt_img->get_result()->fetch_assoc()) {
        $path = $row['image_path'];
        $stmt_upd = $conn->prepare("UPDATE products SET img = ? WHERE id = ?");
        $stmt_upd->bind_param("si", $path, $pid);
        $stmt_upd->execute();
        regenerate_site();
    }
    
    header("Location: product_form.php?id=$pid&status=updated");
    exit;
}

if ($action == 'delete_product_image' && isset($_GET['image_id'])) {
    $img_id = intval($_GET['image_id']);
    
    $res = $conn->query("SELECT product_id, image_path FROM product_images WHERE id = $img_id");
    if ($row = $res->fetch_assoc()) {
        $pid = $row['product_id'];
        $path = $row['image_path'];
        
        // Veritabanından sil
        $conn->query("DELETE FROM product_images WHERE id = $img_id");
        
        // Dosyadan sil
        if ($path && strpos($path, 'uploads/') === 0 && file_exists('../' . $path)) {
            unlink('../' . $path);
        }
        
        // Eğer bu resim ürünün kapak resmiyse (products.img), bir sonrakini ata veya boşalt
        $stmt_p = $conn->prepare("SELECT img FROM products WHERE id = ?");
        $stmt_p->bind_param("i", $pid);
        $stmt_p->execute();
        if ($p_row = $stmt_p->get_result()->fetch_assoc()) {
            if ($p_row['img'] === $path) {
                $stmt_next = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ? LIMIT 1");
                $stmt_next->bind_param("i", $pid);
                $stmt_next->execute();
                $next_img = ($next_row = $stmt_next->get_result()->fetch_assoc()) ? $next_row['image_path'] : '';
                $stmt_upd2 = $conn->prepare("UPDATE products SET img = ? WHERE id = ?");
                $stmt_upd2->bind_param("si", $next_img, $pid);
                $stmt_upd2->execute();
            }
        }
        
        regenerate_site();
        
        $redirect = "index.php?page=products&status=updated";
        if(isset($_GET['redirect_id'])) $redirect = "product_form.php?id=" . intval($_GET['redirect_id']);
        
        header("Location: " . $redirect);
        exit;
    }
}

// ----------------------------------------------------------------
// 3. SLIDER EKLE
// ----------------------------------------------------------------
if ($action == 'add_slider' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $sliderModel = new Slider($conn);
    $title = trim($_POST['title'] ?? '');
    $uploaded_img = handleImageUpload('img_file', '', 1920, 1080);
    $image_path = $uploaded_img ?: trim($_POST['image_path'] ?? '');

    if ($title === '' || $image_path === '') {
        die("Hata: Başlık ve görsel alanları zorunludur.");
    }

    $data = [
        'slider_type' => in_array($_POST['slider_type'], ['main', 'side']) ? $_POST['slider_type'] : 'main',
        'title' => $title,
        'subtitle' => trim($_POST['subtitle'] ?? ''),
        'image_path' => $image_path,
        'button_text' => trim($_POST['button_text'] ?? ''),
        'button_link' => trim($_POST['button_link'] ?? ''),
        'badge_text' => trim($_POST['badge_text'] ?? ''),
        'badge_class' => trim($_POST['badge_class'] ?? ''),
        'sort_order' => intval($_POST['sort_order'] ?? 0),
        'is_active' => intval($_POST['is_active'] ?? 1)
    ];

    if ($sliderModel->create($data)) {
        regenerate_site();
        header("Location: index.php?page=sliders&status=added");
        exit;
    }
}

// ----------------------------------------------------------------
// 3.5. SLIDER DÜZENLE
// ----------------------------------------------------------------
if ($action == 'edit_slider' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $sliderModel = new Slider($conn);
    $id = intval($_POST['id']);
    $title = trim($_POST['title'] ?? '');
    $current_img = trim($_POST['current_img'] ?? '');
    $uploaded_img = handleImageUpload('img_file', $current_img, 1920, 1080);
    $image_path = $uploaded_img ?: (trim($_POST['image_path']) ?: $current_img);

    if ($title === '' || $image_path === '') {
        die("Hata: Başlık ve görsel alanları zorunludur.");
    }

    $data = [
        'slider_type' => in_array($_POST['slider_type'], ['main', 'side']) ? $_POST['slider_type'] : 'main',
        'title' => $title,
        'subtitle' => trim($_POST['subtitle'] ?? ''),
        'image_path' => $image_path,
        'button_text' => trim($_POST['button_text'] ?? ''),
        'button_link' => trim($_POST['button_link'] ?? ''),
        'badge_text' => trim($_POST['badge_text'] ?? ''),
        'badge_class' => trim($_POST['badge_class'] ?? ''),
        'sort_order' => intval($_POST['sort_order'] ?? 0),
        'is_active' => intval($_POST['is_active'] ?? 1)
    ];

    if ($sliderModel->update($id, $data)) {
        regenerate_site();
        header("Location: index.php?page=sliders&status=updated");
        exit;
    }
}

// ----------------------------------------------------------------
// 3.6. SLIDER DURUM DEĞİŞTİR
// ----------------------------------------------------------------
if ($action == 'toggle_slider_status' && isset($_GET['id'])) {
    $sliderModel = new Slider($conn);
    if ($sliderModel->toggleStatus(intval($_GET['id']))) {
        regenerate_site();
        header("Location: index.php?page=sliders&status=updated");
        exit;
    }
}


// ----------------------------------------------------------------
// 12. HAKKIMIZDA / SİTE AYARLARINI GÜNCELLE
// ----------------------------------------------------------------
if ($action == 'update_about_settings' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $settingModel = new Setting($conn);
    $fields = [
        'about_badge', 'about_title', 'about_description', 
        'about_stat1_value', 'about_stat1_label', 
        'about_stat2_value', 'about_stat2_label',
        'about_image_path',
        'contact_address', 'contact_phone', 'contact_email', 'contact_hq_title', 'contact_map_url',
        'footer_brand', 'footer_copy', 'footer_social_web', 'footer_social_email', 'footer_social_share',
        'is_maintenance_mode',
        'iyzico_api_key', 'iyzico_secret_key', 'iyzico_base_url', 'payment_mode'
    ];
    
    foreach ($fields as $key) {
        if (isset($_POST[$key])) {
            $settingModel->set($key, $_POST[$key]);
        }
    }
    
    // Görsel yüklendiyse (Hakkımızda)
    if (isset($_FILES['about_image_file']) && $_FILES['about_image_file']['error'] === UPLOAD_ERR_OK) {
        $about_img = handleImageUpload('about_image_file', '', 1920, 1080);
        if ($about_img) {
            $settingModel->set('about_image_path', $about_img);
        }
    }
    
    regenerate_site();
    header("Location: index.php?page=about_settings&status=success");
    exit;
}

// ----------------------------------------------------------------
// 3.7. SLIDER SİL
// ----------------------------------------------------------------
if ($action == 'delete_slider' && isset($_GET['id'])) {
    $sliderModel = new Slider($conn);
    if ($sliderModel->delete(intval($_GET['id']))) {
        regenerate_site();
        header("Location: index.php?page=sliders&status=deleted");
        exit;
    }
}

// ----------------------------------------------------------------
// 4. KATEGORİ EKLE
// ----------------------------------------------------------------
if ($action == 'add_category' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn->begin_transaction();
    try {
        $categoryModel = new Category($conn);
        $title = trim($_POST['title']);
        
        $data = [
            'title' => $title,
            'icon'  => trim($_POST['icon']),
            'img'   => handleImageUpload('img_file'),
            'url_slug' => slugify(empty($_POST['url_slug']) ? $title : $_POST['url_slug']),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'meta_keywords' => trim($_POST['meta_keywords'] ?? '')
        ];

        if ($categoryModel->create($data)) {
            $conn->commit();
            add_activity_log($conn, "Yeni Kategori Eklendi", "Kategori: $title");
            regenerate_site();
            header("Location: index.php?page=categories&status=added");
            exit;
        } else {
            throw new Exception("Kategori eklenemedi.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        die("Hata: " . $e->getMessage());
    }
}

// ----------------------------------------------------------------
// 4.5. KATEGORİ DÜZENLE
// ----------------------------------------------------------------
if ($action == 'edit_category' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $conn->begin_transaction();
    try {
        $categoryModel = new Category($conn);
        $id = intval($_POST['id']);
        $title = trim($_POST['title']);
        
        $current = $categoryModel->findById($id);
        
        $data = [
            'title' => $title,
            'icon'  => trim($_POST['icon']),
            'img'   => handleImageUpload('img_file', $current['img']),
            'url_slug' => $current['url_slug'],
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'meta_keywords' => trim($_POST['meta_keywords'] ?? '')
        ];

        if ($categoryModel->update($id, $data)) {
            $conn->commit();
            add_activity_log($conn, "Kategori Güncellendi", "Kategori: $title (ID: $id)");
            regenerate_site();
            header("Location: index.php?page=categories&status=updated");
            exit;
        } else {
            throw new Exception("Kategori güncellenemedi.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        die("Hata: " . $e->getMessage());
    }
}

// ----------------------------------------------------------------
// 5. KATEGORİ SİL
// ----------------------------------------------------------------
if ($action == 'delete_category' && isset($_GET['id'])) {
    $categoryModel = new Category($conn);
    $id = intval($_GET['id']);
    
    if ($categoryModel->delete($id)) {
        regenerate_site();
        header("Location: index.php?page=categories&status=deleted");
        exit;
    }
}


// ----------------------------------------------------------------
// 6. KULLANICI DURUMUNU DEĞİŞTİR (ONAY/RET - TOGGLE)
// ----------------------------------------------------------------
if ($action == 'toggle_user_verification' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE users SET is_verified = NOT is_verified WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    add_activity_log($conn, "Kullanıcı Onay Durumu Değiştirildi", "Kullanıcı ID: $id");
    
    if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        $stmt_check = $conn->prepare("SELECT is_verified FROM users WHERE id = ?");
        $stmt_check->bind_param("i", $id);
        $stmt_check->execute();
        $row = $stmt_check->get_result()->fetch_assoc();
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'is_verified' => (int)$row['is_verified']]);
        exit;
    }
    header("Location: index.php?page=users&status=updated");
    exit;
}

// ----------------------------------------------------------------
// 7. KULLANICI SİL (KADEMELİ SİLME)
// ----------------------------------------------------------------
if ($action == 'delete_user' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Önce kullanıcının email adresini alalım (quote_requests silmek için gerekebilir)
    $stmt_u = $conn->prepare("SELECT email FROM users WHERE id = ?");
    $stmt_u->bind_param("i", $id);
    $stmt_u->execute();
    $u_row = $stmt_u->get_result()->fetch_assoc();
    $u_email = $u_row ? $u_row['email'] : '';

    // İlişkili tüm verileri temizle
    $stmt_addr = $conn->prepare("DELETE FROM user_addresses WHERE user_id = ?");
    $stmt_addr->bind_param("i", $id);
    $stmt_addr->execute();

    $stmt_cart = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
    $stmt_cart->bind_param("i", $id);
    $stmt_cart->execute();

    $stmt_orders = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
    $stmt_orders->bind_param("i", $id);
    $stmt_orders->execute();
    
    if ($u_email) {
        $stmt_quote = $conn->prepare("DELETE FROM quote_requests WHERE email = ?");
        $stmt_quote->bind_param("s", $u_email);
        $stmt_quote->execute();
    }

    // Son olarak kullanıcıyı sil
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: index.php?page=users&status=deleted");
        exit;
    } else {
        die("Hata: " . $conn->error);
    }
}

// ----------------------------------------------------------------
// 8. MESAJI OKUNDU İŞARETLE (AJAX)
// ----------------------------------------------------------------
if ($action == 'mark_message_read' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
        exit;
    }
    header("Location: index.php?page=messages");
    exit;
}

// ----------------------------------------------------------------
// 9. YÖNETİCİ İŞLEMLERİ
// ----------------------------------------------------------------
if ($action == 'add_admin' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_id = intval($_POST['role_id']);

    $stmt = $conn->prepare("INSERT INTO admins (name, username, password, role_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $name, $username, $password, $role_id);
    
    if ($stmt->execute()) {
        add_activity_log($conn, "Yeni Yönetici Eklendi", "Yönetici: $name (@$username)");
        header("Location: index.php?page=admin_users&status=success");
    } else {
        header("Location: index.php?page=admin_users&status=error");
    }
    exit;
}

if ($action == 'delete_admin' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($id == $_SESSION['admin_id']) die("Kendi hesabınızı silemezsiniz.");

    $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        add_activity_log($conn, "Yönetici Silindi", "ID: $id");
        header("Location: index.php?page=admin_users&status=deleted");
    }
    exit;
}

if ($action == 'update_role_permissions' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $role_id = intval($_POST['role_id']);
    $permissions = $_POST['permissions'] ?? [];

    $conn->begin_transaction();
    try {
        $conn->query("DELETE FROM admin_role_permissions WHERE role_id = $role_id");
        if (!empty($permissions)) {
            $stmt = $conn->prepare("INSERT INTO admin_role_permissions (role_id, permission_id) VALUES (?, ?)");
            foreach ($permissions as $perm_id) {
                $p_id = intval($perm_id);
                $stmt->bind_param("ii", $role_id, $p_id);
                $stmt->execute();
            }
        }
        $conn->commit();
        add_activity_log($conn, "Rol Yetkileri Güncellendi", "Rol ID: $role_id");
        header("Location: index.php?page=roles&status=success");
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: index.php?page=roles&status=error");
    }
    exit;
}

// ----------------------------------------------------------------
// 9. MESAJI SİL
// ----------------------------------------------------------------
if ($action == 'delete_message' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: index.php?page=messages&status=deleted");
        exit;
    } else {
        die("Hata: " . $conn->error);
    }
}

// ----------------------------------------------------------------
// 10. KULLANICI DÜZENLE (PROFİL)
// ----------------------------------------------------------------
if ($action == 'edit_user' && isset($_POST['user_id'])) {
    $id = intval($_POST['user_id']);
    $stmt_cur = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt_cur->bind_param("i", $id);
    $stmt_cur->execute();
    $current_res = $stmt_cur->get_result();
    if (!$current_res || $current_res->num_rows === 0) {
        header("Location: index.php?page=users&status=updated");
        exit;
    }
    $current_user = $current_res->fetch_assoc();

    $posted_name = trim($_POST['name'] ?? '');
    $name = ($posted_name !== '') ? $posted_name : ($current_user['name'] ?? '');

    if ($posted_name !== '') {
        $parts = preg_split('/\s+/', $posted_name, -1, PREG_SPLIT_NO_EMPTY);
        $last_name = array_pop($parts);
        $first_name = implode(' ', $parts);
        if (empty($first_name)) { $first_name = $last_name; $last_name = ''; }
    } else {
        $first_name = $current_user['first_name'] ?? '';
        $last_name = $current_user['last_name'] ?? '';
    }
    
    $email = trim($_POST['email'] ?? $current_user['email']);
    $phone = trim($_POST['phone'] ?? $current_user['phone']);
    $company = trim($_POST['company'] ?? $current_user['company']);
    $city = trim($_POST['city'] ?? $current_user['city']);
    $district = trim($_POST['district'] ?? $current_user['district']);
    $neighborhood = trim($_POST['neighborhood'] ?? $current_user['neighborhood']);
    $address = trim($_POST['address'] ?? $current_user['address']);
    $is_verified = intval($_POST['is_verified'] ?? 0);
    
    $stmt = $conn->prepare("UPDATE users SET name=?, first_name=?, last_name=?, email=?, phone=?, company=?, city=?, district=?, neighborhood=?, address=?, is_verified=? WHERE id=?");
    $stmt->bind_param("ssssssssssii", $name, $first_name, $last_name, $email, $phone, $company, $city, $district, $neighborhood, $address, $is_verified, $id);
    $stmt->execute();
    
    if(!empty($_POST['new_password'])) {
        $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt_pw = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt_pw->bind_param("si", $hash, $id);
        $stmt_pw->execute();
    }
    
    header("Location: index.php?page=users&status=updated");
    exit;
}

// ----------------------------------------------------------------
// 11. SİPARİŞ DÜZENLE
// ----------------------------------------------------------------
if ($action == 'edit_order' && isset($_POST['order_id'])) {
    $id = intval($_POST['order_id']);
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $city = $_POST['city'] ?? '';
    $district = $_POST['district'] ?? '';
    $neighborhood = $_POST['neighborhood'] ?? '';
    $note = $_POST['note'] ?? '';
    $status = $_POST['status'] ?? 'beklemede';
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $kargo_firma = $_POST['kargo_firma'] ?? '';
    $kargo_takip_no = $_POST['kargo_takip_no'] ?? '';
    
    $stmt = $conn->prepare("UPDATE orders SET full_name=?, email=?, phone=?, address=?, city=?, district=?, neighborhood=?, note=?, status=?, total_amount=?, kargo_firma=?, kargo_takip_no=? WHERE id=?");
    $stmt->bind_param("sssssssssdssi", $full_name, $email, $phone, $address, $city, $district, $neighborhood, $note, $status, $total_amount, $kargo_firma, $kargo_takip_no, $id);

    if ($stmt->execute()) {
        // Entegre Kargo API Senkronizasyonu
        if (!empty($kargo_takip_no)) {
            require_once "../includes/CargoService.php";
            $cargo = new CargoService($conn);
            $cargo->updateOrderStatus($id);
        }
        
        header("Location: index.php?page=orders&status=updated");
        exit;
    } else {
        die("Hata: " . $conn->error);
    }
}

// ----------------------------------------------------------------
// 12. SİPARİŞ DURUM GÜNCELLE (AJAX)
// ----------------------------------------------------------------
if ($action == 'update_order_status' && isset($_GET['oid']) && isset($_GET['status'])) {
    $oid = intval($_GET['oid']);
    $new_status = $_GET['status'];
    
    if (in_array($new_status, ['beklemede','onaylandi','kargolandi','tamamlandi'])) {
        $stmt_ord = $conn->prepare("SELECT email, full_name, order_number, status FROM orders WHERE id = ?");
        $stmt_ord->bind_param("i", $oid);
        $stmt_ord->execute();
        $order_data = $stmt_ord->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
        $stmt->bind_param("si", $new_status, $oid);
        
        if ($stmt->execute()) {
            if ($new_status === 'onaylandi' && $order_data['status'] !== 'onaylandi') {
                $to = $order_data['email'];
                $name = $order_data['full_name'];
                $onum = $order_data['order_number'];
                $subject = "Siparişiniz Onaylandı! - $onum";
                $body = "
                <div style='font-family: sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px;'>
                    <h1 style='color: #006492;'>YNTech B2B Portal</h1>
                    <p>Merhaba <b>$name</b>,</p>
                    <p><b>$onum</b> numaralı siparişiniz onaylanmış ve hazırlık aşamasına geçilmiştir.</p>
                </div>";
                sendEmail($to, $subject, $body);
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false]);
    exit;
}

// ----------------------------------------------------------------
// 13. VERİTABANI YEDEKLEME
// ----------------------------------------------------------------
if ($action == 'clear_currency_cache') {
    $cache_file = '../core/currency_cache.json';
    if (file_exists($cache_file)) {
        unlink($cache_file);
        add_activity_log($conn, 'Döviz Önbelleği Sıfırlandı', 'Dosya silindi ve yeni kurlar çekilecek.');
        header('Location: index.php?page=about_settings&status=updated&msg=currency_cache_cleared');
    } else {
        header('Location: index.php?page=about_settings&status=updated&msg=cache_already_empty');
    }
    exit;
}

if ($action == 'clear_rate_limit_logs') {
    $conn->query("TRUNCATE TABLE rate_limits");
    add_activity_log($conn, 'Rate Limit Logları Temizlendi', 'Hatalı giriş denemeleri sıfırlandı.');
    header('Location: index.php?page=about_settings&status=updated&msg=rate_limits_cleared');
    exit;
}

    $tables = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }

    $sql_dump = "-- YNTech Database Backup\n";
    $sql_dump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $result = $conn->query("SHOW CREATE TABLE $table");
        $row = $result->fetch_row();
        $sql_dump .= "\n\n" . $row[1] . ";\n\n";

        $result = $conn->query("SELECT * FROM $table");
        while ($row = $result->fetch_assoc()) {
            $sql_dump .= "INSERT INTO $table VALUES(";
            $vals = [];
            foreach ($row as $val) {
                if (is_null($val)) $vals[] = "NULL";
                else $vals[] = "'" . $conn->real_escape_string($val) . "'";
            }
            $sql_dump .= implode(",", $vals) . ");\n";
        }
    }
    $sql_dump .= "\n\nSET FOREIGN_KEY_CHECKS=1;";

    $backup_dir = __DIR__ . '/../backups/';
    if (!is_dir($backup_dir)) mkdir($backup_dir, 0777, true);
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    file_put_contents($backup_dir . $filename, $sql_dump);
    
    add_activity_log($conn, "Veritabanı Yedeği Oluşturuldu", "Dosya: $filename");
    
    header("Location: index.php?page=backups&status=created&file=$filename");
    exit;
}

if ($action == 'delete_backup' && isset($_GET['file'])) {
    $file = basename($_GET['file']);
    $path = __DIR__ . '/../backups/' . $file;
    if (file_exists($path)) {
        unlink($path);
        add_activity_log($conn, "Yedek Dosyası Silindi", "Dosya: $file");
    }
    header("Location: index.php?page=backups&status=deleted");
    exit;
}

// ----------------------------------------------------------------
// 12.5. BÜLTEN ABONESİ SİL
// ----------------------------------------------------------------
if ($action == 'delete_subscriber' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM newsletter_emails WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: index.php?page=newsletter&status=deleted");
        exit;
    } else {
        die("Hata: " . $conn->error);
    }
}
?>


<?php
// ============================================================
//  YNTech – Teklif Gönderme İşleyicisi
//  - Veritabanına kaydeder
//  - JSON yanıt döner (toast bildirimi için)
// ============================================================

ob_start(); // Olası PHP uyarılarını yakala
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

require_once __DIR__ . '/../core/config.php';
require_once ROOT_PATH . '/includes/rate_limit.php';

if (!check_rate_limit('quote', 5, 3600)) {
    apiResponse(false, null, 'Çok fazla teklif talebi gönderdiniz. Lütfen bir süre sonra tekrar deneyin.');
}

// CSRF Validation
validate_csrf();

// Sanitize Inputs
$_POST = clean_input($_POST);

function normalize_qty_to_rule(int $qty, int $minQty, int $stepQty): int {
    if ($qty < $minQty) {
        return $minQty;
    }
    $offset = $qty - $minQty;
    if ($offset % $stepQty === 0) {
        return $qty;
    }
    return $minQty + ((int)ceil($offset / $stepQty) * $stepQty);
}

// --- FORM VERİLERİ ---
$full_name  = $_POST['full_name']  ?? '';
$email      = $_POST['email'] ?? '';
$phone      = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
$company    = $_POST['company']    ?? '';
$note       = $_POST['note']       ?? '';
$quote_raw  = $_POST['quote_data'] ?? '[]';
$quote_items = json_decode($quote_raw, true) ?: [];

// Temel doğrulama
if (empty($full_name) || empty($email) || empty($phone)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Lütfen tüm zorunlu alanları doldurun.']);
    exit;
}
if (empty($quote_items)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Teklif listenizde hiç ürün yok.']);
    exit;
}

// Ürün adet kurallarını sunucu tarafında zorunlu uygula
$normalized_items = [];
$total_items = 0;
foreach ($quote_items as $item) {
    $slug = trim((string)($item['slug'] ?? ''));
    $title = trim((string)($item['title'] ?? ($item['name'] ?? '')));
    if ($slug === '' && $title === '') {
        continue;
    }

    if ($slug !== '') {
        $p = $conn->prepare("SELECT name, sku, min_satis_adeti, step, stock_total FROM products WHERE is_active = 1 AND url_slug = ? LIMIT 1");
        $p->bind_param("s", $slug);
    } else {
        $p = $conn->prepare("SELECT name, sku, min_satis_adeti, step, stock_total, url_slug FROM products WHERE is_active = 1 AND name = ? LIMIT 1");
        $p->bind_param("s", $title);
    }
    $p->execute();
    $prod = $p->get_result()->fetch_assoc();
    $p->close();

    if (!$prod) {
        continue;
    }

    $minQty = max(1, intval($prod['min_satis_adeti'] ?? 1));
    $stepQty = max(1, intval($prod['step'] ?? 1));
    $stockTotal = max(0, intval($prod['stock_total'] ?? 0));
    if ($stockTotal < $minQty) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => '"' . $prod['name'] . '" ürünü için stok yetersiz.']);
        exit;
    }

    $qty = normalize_qty_to_rule(intval($item['quantity'] ?? $minQty), $minQty, $stepQty);
    if ($qty > $stockTotal) {
        $maxAllowed = $minQty + ((int)floor(($stockTotal - $minQty) / $stepQty) * $stepQty);
        if ($maxAllowed < $minQty) {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => '"' . $prod['name'] . '" ürünü için stok yetersiz.']);
            exit;
        }
        $qty = $maxAllowed;
    }

    $row = $item;
    $row['name'] = $prod['name'];
    $row['title'] = $prod['name'];
    $row['sku'] = $prod['sku'] ?? ($item['sku'] ?? '');
    $row['slug'] = $slug !== '' ? $slug : ($prod['url_slug'] ?? '');
    $row['min'] = $minQty;
    $row['step'] = $stepQty;
    $row['quantity'] = $qty;
    $normalized_items[] = $row;
    $total_items += $qty;
}

if (empty($normalized_items)) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Teklif listenizde geçerli ürün bulunamadı.']);
    exit;
}

// Veritabanına kaydet
$products_json = json_encode($normalized_items, JSON_UNESCAPED_UNICODE);

$stmt = $conn->prepare("INSERT INTO quote_requests (full_name, email, phone, company, note, products, total_items) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssssssi", $full_name, $email, $phone, $company, $note, $products_json, $total_items);

if ($stmt->execute()) {
    // --- Admin Bildirim Maili ---
    try {
        $mail = getMailer();
        $mail->addAddress($mail->Username);
        $mail->addReplyTo($email, $full_name);
        $mail->isHTML(true); // HTML olarak gönder
        $mail->Timeout = 10; // 10 saniye bekle (Hata almamak için)
        $mail->Subject = "Yeni Teklif Talebi: " . $full_name;
        
        $items_html = "<ul>";
        foreach($normalized_items as $item) {
            $items_html .= "<li><b>{$item['name']}</b> ({$item['sku']}) - Adet: {$item['quantity']}</li>";
        }
        $items_html .= "</ul>";

        $mail->Body = "<h2>Yeni Bir Teklif Talebi Alındı</h2>" .
                      "<p><b>Müşteri:</b> {$full_name}</p>" .
                      "<p><b>E-Posta:</b> {$email}</p>" .
                      "<p><b>Telefon:</b> {$phone}</p>" .
                      "<p><b>Şirket:</b> {$company}</p>" .
                      "<hr><h3>Ürünler:</h3>" . $items_html .
                      "<p><b>Müşteri Notu:</b><br>" . nl2br($note) . "</p>";
        
        $mail->send();
    } catch (Exception $e) {
        // Mail gitmese de süreç başarılı devam etsin (DB'ye kaydedildi)
        error_log("Teklif Mail Hatası: " . $e->getMessage());
    }

    apiResponse(true, ['message' => 'Teklif talebiniz başarıyla gönderildi!']);
} else {
    apiResponse(false, null, 'Bir hata oluştu, lütfen tekrar deneyin.');
}

$stmt->close();
$conn->close();
exit;

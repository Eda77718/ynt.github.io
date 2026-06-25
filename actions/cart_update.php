<?php
// cart_update.php — Sepet adedi güncelle (Baskı Fiyatı Dahil) / ürün sil (AJAX)
if(!session_id()) session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum süresi dolmuş.']);
    exit;
}

require_once __DIR__ . '/../core/config.php';
// CSRF Check
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Güvenlik hatası: Geçersiz CSRF token.']);
    exit;
}

$user_id    = intval($_SESSION['user_id']);
$action     = $_POST['action'] ?? '';
$item_id    = intval($_POST['item_id'] ?? 0);
$quantity   = intval($_POST['quantity'] ?? 0);

function normalize_qty_to_rule(int $qty, int $minQty, int $stepQty): int {
    if ($qty < $minQty) return $minQty;
    $offset = $qty - $minQty;
    if ($offset % $stepQty === 0) return $qty;
    return $minQty + ((int)ceil($offset / $stepQty) * $stepQty);
}

if ($action === 'remove') {
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $item_id, $user_id);
    $stmt->execute();
    $stmt->close();
} elseif ($action === 'update' && $quantity > 0) {
    // Mevcut sepet satırını ve ürün kurallarını çek
    $chk = $conn->prepare("
        SELECT ci.printing_type, ci.printing_side, p.stock_total, p.min_satis_adeti, p.step
        FROM cart_items ci 
        JOIN products p ON ci.product_id = p.id 
        WHERE ci.id = ? AND ci.user_id = ?
    ");
    $chk->bind_param("ii", $item_id, $user_id);
    $chk->execute();
    $cart_item = $chk->get_result()->fetch_assoc();
    $chk->close();

    if (!$cart_item) {
        echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı.']);
        exit;
    }

    $stockTotal = max(0, intval($cart_item['stock_total'] ?? 0));
    $minQty = max(1, intval($cart_item['min_satis_adeti'] ?? 1));
    $stepQty = max(1, intval($cart_item['step'] ?? 1));
    $normalizedQty = normalize_qty_to_rule($quantity, $minQty, $stepQty);

    if ($normalizedQty > $stockTotal) {
        echo json_encode(['success' => false, 'message' => 'Stok sınırına ulaşıldı.']); 
        exit;
    }

    // BASKI FİYATI YENİDEN HESAPLAMA
    $new_printing_price = 0;
    if (!empty($cart_item['printing_type'])) {
        $pt = $cart_item['printing_type'];
        $ps = $cart_item['printing_side'];
        $q = $normalizedQty;

        // Ürün ayarlarını çek
        $stmt_set = $conn->prepare("SELECT p.printing_settings FROM products p JOIN cart_items ci ON ci.product_id = p.id WHERE ci.id = ?");
        $stmt_set->bind_param("i", $item_id);
        $stmt_set->execute();
        $p_sets = json_decode($stmt_set->get_result()->fetch_assoc()['printing_settings'] ?? '{}', true);
        
        $type_data = $p_sets['types'][$pt] ?? null;
        if ($type_data) {
            $setup = floatval($type_data['setup']);
            $unit = floatval($type_data['unit']);
            if ($ps === 'Tek Yön') {
                $new_printing_price = ($q <= 30) ? $setup : ($unit * $q);
            } else {
                $new_printing_price = ($q <= 30) ? ($setup * 2) : ($unit * 2 * $q);
            }
        } else {
            // Varsayılan Tarifeler
            $defaults = ['Lazer Baskı'=>750,'UV Baskı'=>750,'Serigrafi Baskı'=>750,'Tampon Baskı'=>750,'Nakış'=>750,'DTF Baskı'=>750,'Sıcak Baskı'=>750,'Gofre Baskı'=>750];
            $setup = $defaults[$pt] ?? 750;
            $unit = (str_contains($pt, 'Nakış') || str_contains($pt, 'DTF')) ? 35 : 20;
            if ($ps === 'Tek Yön') {
                $new_printing_price = ($q <= 30) ? $setup : ($unit * $q);
            } else {
                $new_printing_price = ($q <= 30) ? ($setup * 2) : ($unit * 2 * $q);
            }
        }
    }

    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ?, printing_price = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("idii", $normalizedQty, $new_printing_price, $item_id, $user_id);
    $stmt->execute();
    $stmt->close();
    
    $response_print_price = $new_printing_price;
} elseif ($action === 'update_options') {
    $ptype = $_POST['printing_type'] ?? '';
    $pside = $_POST['printing_side'] ?? '';
    $ptext = $_POST['printing_text'] ?? '';

    // Mevcut ürünü ve adedi çek
    $chk = $conn->prepare("SELECT quantity FROM cart_items WHERE id = ? AND user_id = ?");
    $chk->bind_param("ii", $item_id, $user_id);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    $chk->close();

    if ($row) {
        $qty = intval($row['quantity']);
        $new_printing_price = 0;
        
        if (!empty($ptype)) {
            // Ürün ayarlarını çek
            $stmt_set = $conn->prepare("SELECT p.printing_settings FROM products p JOIN cart_items ci ON ci.product_id = p.id WHERE ci.id = ?");
            $stmt_set->bind_param("i", $item_id);
            $stmt_set->execute();
            $p_sets = json_decode($stmt_set->get_result()->fetch_assoc()['printing_settings'] ?? '{}', true);
            
            $type_data = $p_sets['types'][$ptype] ?? null;
            if ($type_data) {
                $setup = floatval($type_data['setup']);
                $unit = floatval($type_data['unit']);
                if ($pside === 'Tek Yön') {
                    $new_printing_price = ($qty <= 30) ? $setup : ($unit * $qty);
                } else {
                    $new_printing_price = ($qty <= 30) ? ($setup * 2) : ($unit * 2 * $qty);
                }
            } else {
                // Varsayılan Tarifeler
                $defaults = ['Lazer Baskı'=>750,'UV Baskı'=>750,'Serigrafi Baskı'=>750,'Tampon Baskı'=>750,'Nakış'=>750,'DTF Baskı'=>750,'Sıcak Baskı'=>750,'Gofre Baskı'=>750];
                $setup = $defaults[$ptype] ?? 750;
                $unit = (str_contains($ptype, 'Nakış') || str_contains($ptype, 'DTF')) ? 35 : 20;
                if ($pside === 'Tek Yön') {
                    $new_printing_price = ($qty <= 30) ? $setup : ($unit * $qty);
                } else {
                    $new_printing_price = ($qty <= 30) ? ($setup * 2) : ($unit * 2 * $qty);
                }
            }
        }

        // Logo Upload İşlemi
        $logo_path = null;
        if (isset($_FILES['printing_logo']) && $_FILES['printing_logo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/uploads/cart_logos/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $ext = pathinfo($_FILES['printing_logo']['name'], PATHINFO_EXTENSION);
            $filename = 'logo_' . $item_id . '_' . time() . '.' . $ext;
            $target = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['printing_logo']['tmp_name'], $target)) {
                $logo_path = 'uploads/cart_logos/' . $filename;
            }
        }

        if ($logo_path) {
            $stmt = $conn->prepare("UPDATE cart_items SET printing_type = ?, printing_side = ?, printing_text = ?, printing_logo = ?, printing_price = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ssssdii", $ptype, $pside, $ptext, $logo_path, $new_printing_price, $item_id, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE cart_items SET printing_type = ?, printing_side = ?, printing_text = ?, printing_price = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("sssdii", $ptype, $pside, $ptext, $new_printing_price, $item_id, $user_id);
        }
        $stmt->execute();
        $stmt->close();

        $cnt = $conn->query("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = $user_id")->fetch_assoc();
        $cart_count = (int)($cnt['total'] ?? 0);

        echo json_encode([
            'success' => true, 
            'cart_count' => $cart_count, 
            'new_printing_price' => $new_printing_price,
            'message' => 'Seçenekler güncellendi.'
        ]);
        exit;
    }
} elseif ($action === 'clear') {
    $conn->query("DELETE FROM cart_items WHERE user_id = $user_id");
}

$cnt = $conn->query("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = $user_id")->fetch_assoc();
$cart_count = (int)($cnt['total'] ?? 0);

$response = ['success' => true, 'cart_count' => $cart_count];
if (isset($normalizedQty)) {
    $response['normalized_qty'] = $normalizedQty;
    $response['new_printing_price'] = $response_print_price ?? 0;
}
echo json_encode($response);
exit;

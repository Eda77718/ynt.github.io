<?php
require_once __DIR__ . '/../core/config.php';

use YNTech\Models\Cart;

if (!isset($_SESSION['user_id'])) {
    apiResponse(false, null, 'Lütfen giriş yapın.', 401);
}

try {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        throw new Exception("Güvenlik hatası: Geçersiz CSRF token.");
    }
    $user_id    = intval($_SESSION['user_id']);
    $product_id = intval($_POST['product_id'] ?? 0);
    $quantity   = intval($_POST['quantity'] ?? 1);
    
    if (!$product_id) {
        throw new Exception("Geçersiz ürün.");
    }

    $printing_logo = null;
    // 3. Logo yüklemesi kontrolü (Güvenli yöntem)
    if (isset($_FILES['printing_logo']) && $_FILES['printing_logo']['error'] === UPLOAD_ERR_OK) {
        $allowed_mimes = [
            'image/jpeg', 'image/png', 'image/svg+xml', 
            'application/pdf', 'application/postscript', // AI/EPS için
            'application/octet-stream' // CDR vb için bazen gerekir
        ];
        
        $validation = validate_upload($_FILES['printing_logo'], $allowed_mimes);
        
        if (!$validation['valid']) {
            throw new Exception($validation['error']);
        }

        $upload_dir = ROOT_PATH . '/uploads/cart_logos/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $target = $upload_dir . $validation['new_name'];
        if (move_uploaded_file($_FILES['printing_logo']['tmp_name'], $target)) {
            $printing_logo = 'uploads/cart_logos/' . $validation['new_name'];
        } else {
            throw new Exception("Logo sunucuya kaydedilemedi.");
        }
    }

    // Ürün varlık kontrolü
    $p_stmt = $conn->prepare("SELECT id, name FROM products WHERE id = ? AND is_active = 1 LIMIT 1");
    $p_stmt->bind_param("i", $product_id);
    $p_stmt->execute();
    $product = $p_stmt->get_result()->fetch_assoc();
    if (!$product) {
        throw new Exception("Ürün bulunamadı.");
    }

    $cartService = new \YNTech\Services\CartService($conn, $user_id);
    $success = $cartService->addToCart($product_id, $quantity, [
        'type' => $_POST['printing_type'] ?? null,
        'side' => $_POST['printing_side'] ?? null,
        'price' => floatval($_POST['printing_price'] ?? 0),
        'text' => $_POST['printing_text'] ?? null,
        'logo' => $printing_logo
    ]);

    if ($success) {
        apiResponse(true, [
            'message' => 'Ürün sepete eklendi.',
            'cart_count' => (new \YNTech\Models\Cart($conn, $user_id))->getCount()
        ]);
    } else {
        throw new Exception("Ürün sepete eklenirken bir hata oluştu.");
    }

} catch (Exception $e) {
    apiResponse(false, null, $e->getMessage());
}

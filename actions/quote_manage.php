<?php
/**
 * YNTech - Quote Management Handler
 */
require_once "../core/config.php";
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    apiResponse(false, null, 'Lütfen giriş yapın.', 401);
}

validate_csrf();

$action = $_POST['action'] ?? '';
$user_id = intval($_SESSION['user_id']);

switch ($action) {
    case 'add':
        $product_id = intval($_POST['product_id'] ?? 0);
        $quantity = intval($_POST['quantity'] ?? 1);
        
        if ($product_id <= 0) apiResponse(false, null, 'Geçersiz ürün.');

        // Check if exists
        $check = $conn->prepare("SELECT id FROM quote_items WHERE user_id = ? AND product_id = ? LIMIT 1");
        $check->bind_param("ii", $user_id, $product_id);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $stmt = $conn->prepare("UPDATE quote_items SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
            $stmt->bind_param("iii", $quantity, $user_id, $product_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO quote_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $user_id, $product_id, $quantity);
        }
        
        if ($stmt->execute()) apiResponse(true, ['message' => 'Teklif listesine eklendi.']);
        else apiResponse(false, null, 'Hata oluştu.');
        break;

    case 'remove':
        $product_id = intval($_POST['product_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM quote_items WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        if ($stmt->execute()) apiResponse(true, ['message' => 'Ürün kaldırıldı.']);
        else apiResponse(false, null, 'Hata oluştu.');
        break;

    case 'clear':
        $stmt = $conn->prepare("DELETE FROM quote_items WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) apiResponse(true, ['message' => 'Liste temizlendi.']);
        else apiResponse(false, null, 'Hata oluştu.');
        break;

    default:
        apiResponse(false, null, 'Geçersiz eylem.');
        break;
}

<?php
namespace YNTech\Models;

class Cart {
    private $db;
    private $userId;

    public function __construct($db, $userId) {
        $this->db = $db;
        $this->userId = intval($userId);
    }

    public function getItems() {
        $stmt = $this->db->prepare("
            SELECT ci.*, p.name, p.price, p.currency, p.img, p.sku 
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.user_id = ?
            ORDER BY ci.id DESC
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function addItem($productId, $quantity, $printingData = []) {
        $productId = intval($productId);
        $quantity = intval($quantity);
        
        $pType  = $printingData['type'] ?? null;
        $pSide  = $printingData['side'] ?? null;
        $pPrice = floatval($printingData['price'] ?? 0);
        $pText  = $printingData['text'] ?? null;
        $pLogo  = $printingData['logo'] ?? null;

        // Check for existing item with same options
        $stmt = $this->db->prepare("
            SELECT id, quantity FROM cart_items 
            WHERE user_id = ? AND product_id = ? 
            AND (printing_type = ? OR (printing_type IS NULL AND ? IS NULL)) 
            AND (printing_side = ? OR (printing_side IS NULL AND ? IS NULL))
            AND (printing_text = ? OR (printing_text IS NULL AND ? IS NULL))
            AND (printing_logo = ? OR (printing_logo IS NULL AND ? IS NULL))
            LIMIT 1
        ");
        $stmt->bind_param("iissssssss", 
            $this->userId, $productId, 
            $pType, $pType, 
            $pSide, $pSide,
            $pText, $pText,
            $pLogo, $pLogo
        );
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $newQty = $existing['quantity'] + $quantity;
            $up = $this->db->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
            $up->bind_param("ii", $newQty, $existing['id']);
            return $up->execute();
        } else {
            $ins = $this->db->prepare("INSERT INTO cart_items (user_id, product_id, quantity, printing_type, printing_side, printing_price, printing_text, printing_logo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param("iiissdss", $this->userId, $productId, $quantity, $pType, $pSide, $pPrice, $pText, $pLogo);
            return $ins->execute();
        }
    }

    public function getCount() {
        $stmt = $this->db->prepare("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = ?");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return (int)($res['total'] ?? 0);
    }

    public function clear() {
        $stmt = $this->db->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt->bind_param("i", $this->userId);
        return $stmt->execute();
    }
}

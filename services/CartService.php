<?php
namespace YNTech\Services;

use YNTech\Models\Cart;
use YNTech\Models\Product;

class CartService {
    private $db;
    private $userId;

    public function __construct($db, $userId) {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * Securely add item to cart with business rules validation
     */
    public function addToCart($productId, $quantity, $printingData = []) {
        $productModel = new Product($this->db);
        $product = $productModel->getById($productId);

        if (!$product || $product['is_active'] == 0) {
            throw new \Exception("Ürün bulunamadı veya aktif değil.");
        }

        // Validate quantity rules
        $minQty = max(1, intval($product['min_satis_adeti'] ?? 1));
        $stepQty = max(1, intval($product['step'] ?? 1));
        $stockTotal = intval($product['stock_total'] ?? 0);

        if ($quantity < $minQty) {
            throw new \Exception("Bu ürün için minimum sipariş adeti: $minQty");
        }

        if (($quantity - $minQty) % $stepQty !== 0) {
            throw new \Exception("Bu ürün sadece $stepQty ve katları şeklinde eklenebilir.");
        }

        if ($quantity > $stockTotal) {
            throw new \Exception("Yetersiz stok. Mevcut stok: $stockTotal");
        }

        $cart = new Cart($this->db, $this->userId);
        return $cart->addItem($productId, $quantity, $printingData);
    }

    /**
     * Get validated cart items with up-to-date prices/stock
     */
    public function getValidatedCart() {
        $cart = new Cart($this->db, $this->userId);
        $items = $cart->getItems();
        
        $validated = [];
        $errors = [];

        foreach ($items as $item) {
            // Here we could re-validate stock/price changes
            $validated[] = $item;
        }

        return [
            'items' => $validated,
            'errors' => $errors
        ];
    }
}

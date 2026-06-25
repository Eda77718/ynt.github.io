<?php
namespace YNTech\Services;

use YNTech\Models\Order;
use YNTech\Models\Cart;

class OrderService {
    private $db;
    private $userId;

    public function __construct($db, $userId) {
        $this->db = $db;
        $this->userId = $userId;
    }

    /**
     * Process a full order from cart to DB
     */
    public function processCheckout($checkoutData) {
        $this->db->begin_transaction();
        
        try {
            $cart = new \YNTech\Models\Cart($this->db, $this->userId);
            $items = $cart->getItems();
            
            if (empty($items)) {
                throw new \Exception("Sepetiniz boş.");
            }

            // 1. Final Validation & Totals Calculation
            $usd_rate = getUsdRate($this->db);
            $subtotal_tl = 0;
            $printing_tl = 0;
            $valid_products = [];

            foreach ($items as $item) {
                $minQty = max(1, intval($item['min_satis_adeti'] ?? 1));
                $stepQty = max(1, intval($item['step'] ?? 1));
                $stock = max(0, intval($item['stock_total'] ?? 0));
                $qty = intval($item['quantity'] ?? 0);

                if ($stock < $minQty || $qty > $stock || ($qty - $minQty) % $stepQty !== 0) {
                    throw new \Exception("\"{$item['name']}\" ürünü için stok veya adet kuralları değişti.");
                }

                $valid_products[] = $item;
                $p = floatval(str_replace(',', '.', $item['price']));
                $item_total = $p * $qty;
                $subtotal_tl += ($item['currency'] === 'USD') ? ($item_total * $usd_rate) : $item_total;
                $printing_tl += floatval($item['printing_price'] ?? 0);
            }

            $tax_tl = ($subtotal_tl + $printing_tl) * 0.20;
            $total_amount = $subtotal_tl + $printing_tl + $tax_tl;

            // Update checkoutData with calculated totals
            $checkoutData['total'] = $total_amount;
            $checkoutData['products_json'] = json_encode($valid_products, JSON_UNESCAPED_UNICODE);

            // 2. Create Order
            $orderModel = new \YNTech\Models\Order($this->db, $this->userId);
            $orderNumber = $orderModel->create($checkoutData);

            if (!$orderNumber) {
                throw new \Exception("Sipariş oluşturulamadı.");
            }

            // 3. Update Stock
            $orderModel->updateStock($valid_products);

            // 4. Clear Cart
            $cart->clear();

            $this->db->commit();
            yn_log("Order Created: $orderNumber - User ID: " . $this->userId);
            
            return [
                'success' => true,
                'order_number' => $orderNumber
            ];

        } catch (\Exception $e) {
            if ($this->db->connect_errno === 0 && $this->db->ping()) {
                 $this->db->rollback();
            }
            yn_log("Checkout Error: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}

<?php
namespace YNTech\Models;

class Order {
    private $db;
    private $userId;

    public function __construct($db, $userId) {
        $this->db = $db;
        $this->userId = intval($userId);
    }

    public function create($data) {
        $billingType = $data['billing_type'] ?? 'individual';
        $companyName = $data['company_name'] ?? '';
        $taxOffice   = $data['tax_office'] ?? '';
        $taxNo       = $data['tax_no'] ?? '';
        $kFirma      = $data['kargo_firma'] ?? 'aras';
        $kUcret      = $data['kargo_ucret_tipi'] ?? 'prepaid';
        $fullName    = $data['full_name'];
        $email       = $data['email'];
        $phone       = $data['phone'];
        $address     = $data['address'];
        $city        = $data['city'];
        $dist        = $data['district'];
        $neigh       = $data['neighborhood'];
        $note        = $data['note'] ?? '';
        $total       = $data['total'];
        $currency    = $data['currency'] ?? 'TRY';
        $productsJson = $data['products_json'];

        $stmt = $this->db->prepare("
            INSERT INTO orders (
                user_id, billing_type, company_name, tax_office, tax_no, 
                full_name, email, phone, address, city, 
                district, neighborhood, note, total_amount, currency, 
                products, kargo_firma, kargo_ucret_tipi
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("issssssssssssdssss", 
            $this->userId, $billingType, $companyName, $taxOffice, $taxNo, 
            $fullName, $email, $phone, $address, $city, 
            $dist, $neigh, $note, $total, $currency, 
            $productsJson, $kFirma, $kUcret
        );

        if ($stmt->execute()) {
            $orderId = $this->db->insert_id;
            $orderNumber = "YN-" . str_pad($orderId, 5, '0', STR_PAD_LEFT);
            $this->db->query("UPDATE orders SET order_number = '$orderNumber' WHERE id = $orderId");
            return $orderNumber;
        }
        return false;
    }

    public function updateStock($products) {
        foreach ($products as $p) {
            $pid = intval($p['product_id']);
            $qty = intval($p['quantity']);
            // Atomic update with negative check
            $success = $this->db->query("UPDATE products SET stock_total = stock_total - $qty WHERE id = $pid AND stock_total >= $qty");
            if ($this->db->affected_rows === 0) {
                throw new \Exception("Stok yetersiz veya ürün bulunamadı (ID: $pid).");
            }
        }
    }

    public function getUserOrders() {
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

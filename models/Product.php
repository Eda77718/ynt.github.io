<?php
namespace YNTech\Models;

class Product {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getAll($limit = 100, $offset = 0) {
        $stmt = $this->db->prepare("SELECT p.*, c.title as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            "INSERT INTO products (
                category_id, name, group_code, url_slug, sku, description, 
                meta_description, meta_keywords, price, currency, img, color, 
                dimensions, stock_total, is_active, min_satis_adeti, step, 
                color_type, color_hex, color_swatch, is_quote_only, 
                is_out_of_stock, tax_rate, printing_settings, trase_url, trase_enabled
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        
        $stmt->bind_param("issssssssssssiiiisssiiissi", 
            $data['category_id'], $data['name'], $data['group_code'], $data['url_slug'], $data['sku'], 
            $data['description'], $data['meta_description'], $data['meta_keywords'], $data['price'], 
            $data['currency'], $data['img'], $data['color'], $data['dimensions'], $data['stock_total'], 
            $data['is_active'], $data['min_satis_adeti'], $data['step'], $data['color_type'], 
            $data['color_hex'], $data['color_swatch'], $data['is_quote_only'], $data['is_out_of_stock'], 
            $data['tax_rate'], $data['printing_settings'], $data['trase_url'], $data['trase_enabled']
        );

        if ($stmt->execute()) {
            return $this->db->insert_id;
        }
        return false;
    }

    public function update($id, $data) {
        $fields = [];
        $params = [];
        $types = "";

        foreach ($data as $key => $val) {
            $fields[] = "$key = ?";
            $params[] = $val;
            $types .= is_int($val) ? "i" : (is_double($val) ? "d" : "s");
        }

        $sql = "UPDATE products SET " . implode(", ", $fields) . " WHERE id = ?";
        $params[] = $id;
        $types .= "i";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }

    public function delete($id) {
        // Delete gallery images first
        $res = $this->db->query("SELECT image_path FROM product_images WHERE product_id = " . intval($id));
        while ($row = $res->fetch_assoc()) {
            $path = '../' . $row['image_path'];
            if (file_exists($path)) @unlink($path);
        }
        $this->db->query("DELETE FROM product_images WHERE product_id = " . intval($id));
        
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function toggleStatus($id) {
        $stmt = $this->db->prepare("UPDATE products SET is_active = NOT is_active WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function addImage($productId, $path, $sortOrder = 0) {
        $stmt = $this->db->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $productId, $path, $sortOrder);
        return $stmt->execute();
    }

    public function getImages($productId) {
        $stmt = $this->db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

<?php
namespace YNTech\Controllers;

class ProductController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function show($slug) {
        $stmt = $this->db->prepare("
            SELECT p.*, c.title as cat_title, c.url_slug as cat_slug 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE p.url_slug = ? AND p.is_active = 1 LIMIT 1
        ");
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        $prod = $stmt->get_result()->fetch_assoc();

        if (!$prod) return null;

        // Gallery
        $img_res = $this->db->query("SELECT image_path FROM product_images WHERE product_id = {$prod['id']} ORDER BY sort_order ASC, id ASC");
        $gallery = [];
        while ($img_row = $img_res->fetch_assoc()) $gallery[] = $img_row['image_path'];
        if (empty($gallery) && !empty($prod['img'])) $gallery[] = $prod['img'];
        if (empty($gallery)) $gallery[] = 'assets/img/no-image.png';

        // Variants
        $variants = [];
        if (!empty($prod['group_code'])) {
            $stmt2 = $this->db->prepare("SELECT * FROM products WHERE group_code = ? AND id != ? AND is_active = 1");
            $stmt2->bind_param("si", $prod['group_code'], $prod['id']);
            $stmt2->execute();
            $res = $stmt2->get_result();
            while ($v = $res->fetch_assoc()) $variants[] = $v;
        }

        return [
            'product'  => $prod,
            'gallery'  => $gallery,
            'variants' => $variants
        ];
    }
}

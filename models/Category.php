<?php
namespace YNTech\Models;

class Category {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getAll() {
        $res = $this->db->query("SELECT * FROM categories ORDER BY title ASC");
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO categories (title, icon, img, url_slug, meta_description, meta_keywords) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", 
            $data['title'], $data['icon'], $data['img'], 
            $data['url_slug'], $data['meta_description'], $data['meta_keywords']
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
            $types .= is_int($val) ? "i" : "s";
        }

        $sql = "UPDATE categories SET " . implode(", ", $fields) . " WHERE id = ?";
        $params[] = $id;
        $types .= "i";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }

    public function delete($id) {
        // Delete image first
        $res = $this->db->query("SELECT img FROM categories WHERE id = " . intval($id));
        if ($row = $res->fetch_assoc()) {
            $path = '../' . $row['img'];
            if ($row['img'] && file_exists($path)) @unlink($path);
        }
        
        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function findBySlug($slug) {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE url_slug = ? LIMIT 1");
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getProducts($categoryId, $activeOnly = true, $order = 'id ASC') {
        $where = $activeOnly ? "WHERE category_id = ? AND is_active = 1" : "WHERE category_id = ?";
        $sql = "SELECT * FROM products $where ORDER BY $order";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $categoryId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}


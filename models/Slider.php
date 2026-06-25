<?php
namespace YNTech\Models;

class Slider {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM slider_items WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getActive($type = 'main') {
        $stmt = $this->db->prepare("SELECT * FROM slider_items WHERE slider_type = ? AND is_active = 1 ORDER BY sort_order ASC, id DESC");
        $stmt->bind_param("s", $type);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAll($type = null) {
        if ($type) {
            $stmt = $this->db->prepare("SELECT * FROM slider_items WHERE slider_type = ? ORDER BY sort_order ASC, id DESC");
            $stmt->bind_param("s", $type);
        } else {
            $stmt = $this->db->prepare("SELECT * FROM slider_items ORDER BY slider_type, sort_order ASC, id DESC");
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO slider_items (slider_type, title, subtitle, image_path, button_text, button_link, badge_text, badge_class, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssii", 
            $data['slider_type'], $data['title'], $data['subtitle'], 
            $data['image_path'], $data['button_text'], $data['button_link'], 
            $data['badge_text'], $data['badge_class'], $data['sort_order'], $data['is_active']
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
            $types .= (is_int($val)) ? "i" : "s";
        }

        $sql = "UPDATE slider_items SET " . implode(", ", $fields) . " WHERE id = ?";
        $params[] = $id;
        $types .= "i";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }

    public function delete($id) {
        $res = $this->db->query("SELECT image_path FROM slider_items WHERE id = " . intval($id));
        if ($row = $res->fetch_assoc()) {
            $path = '../' . $row['image_path'];
            if ($row['image_path'] && file_exists($path)) @unlink($path);
        }
        $stmt = $this->db->prepare("DELETE FROM slider_items WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function toggleStatus($id) {
        $stmt = $this->db->prepare("UPDATE slider_items SET is_active = NOT is_active WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}

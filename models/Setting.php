<?php
namespace YNTech\Models;

class Setting {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function get($key, $default = null) {
        $stmt = $this->db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ? $res['setting_value'] : $default;
    }

    public function getAll() {
        $res = $this->db->query("SELECT * FROM site_settings");
        $settings = [];
        while ($row = $res->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public function set($key, $value) {
        $stmt = $this->db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("sss", $key, $value, $value);
        return $stmt->execute();
    }

    public function setMultiple($data) {
        foreach ($data as $key => $value) {
            $this->set($key, $value);
        }
        return true;
    }

    public function isMaintenanceMode() {
        return $this->get('is_maintenance_mode', '0') === '1';
    }
}

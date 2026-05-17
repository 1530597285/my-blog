<?php
require_once __DIR__ . '/../database.php';

class SettingsModel {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function get($key) {
        $stmt = $this->db->getPdo()->prepare("SELECT value FROM settings WHERE key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['value'] : null;
    }
    
    public function set($key, $value) {
        $stmt = $this->db->getPdo()->prepare("
            INSERT INTO settings (key, value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT(key) DO UPDATE SET value = ?, updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$key, $value, $value]);
    }
    
    public function getAll() {
        $stmt = $this->db->getPdo()->query("SELECT * FROM settings");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
        }
        return $result;
    }
}

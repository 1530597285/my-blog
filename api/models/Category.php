<?php
require_once __DIR__ . '/../database.php';

class CategoryModel {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getAll() {
        $stmt = $this->db->getPdo()->query("SELECT * FROM categories ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getBySlug($slug) {
        $stmt = $this->db->getPdo()->prepare("SELECT * FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getById($id) {
        $stmt = $this->db->getPdo()->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllWithCount() {
        $stmt = $this->db->getPdo()->query("
            SELECT c.*, COUNT(a.id) as article_count 
            FROM categories c 
            LEFT JOIN articles a ON c.id = a.category_id 
            GROUP BY c.id 
            ORDER BY c.id ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function create($name, $slug) {
        $stmt = $this->db->getPdo()->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);
        return $this->db->getPdo()->lastInsertId();
    }
    
    public function update($id, $name, $slug) {
        $stmt = $this->db->getPdo()->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
        $stmt->execute([$name, $slug, $id]);
    }
    
    public function delete($id) {
        $stmt = $this->db->getPdo()->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
    }
}

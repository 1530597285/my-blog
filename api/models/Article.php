<?php
require_once __DIR__ . '/../database.php';

class ArticleModel {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function getAll($page = 1, $pageSize = 10) {
        $offset = ($page - 1) * $pageSize;
        $stmt = $this->db->getPdo()->prepare("
            SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            ORDER BY a.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$pageSize, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getByCategory($slug, $page = 1, $pageSize = 10) {
        $offset = ($page - 1) * $pageSize;
        $stmt = $this->db->getPdo()->prepare("
            SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE c.slug = ? 
            ORDER BY a.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$slug, $pageSize, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getByCategoryId($id, $page = 1, $pageSize = 50) {
        $offset = ($page - 1) * $pageSize;
        $stmt = $this->db->getPdo()->prepare("
            SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE a.category_id = ? 
            ORDER BY a.created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$id, $pageSize, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getById($id) {
        $stmt = $this->db->getPdo()->prepare("
            SELECT a.*, c.name as category_name 
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function incrementViews($id) {
        $stmt = $this->db->getPdo()->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    public function incrementLikes($id) {
        $stmt = $this->db->getPdo()->prepare("UPDATE articles SET likes = likes + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    public function incrementDislikes($id) {
        $stmt = $this->db->getPdo()->prepare("UPDATE articles SET dislikes = dislikes + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    public function getVoteStatus($ip, $articleId) {
        $stmt = $this->db->getPdo()->prepare("SELECT type FROM like_logs WHERE ip = ? AND article_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$ip, $articleId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['type'] : null;
    }
    
    public function recordVote($ip, $articleId, $type) {
        // 先删除现有记录
        $stmt = $this->db->getPdo()->prepare("DELETE FROM like_logs WHERE ip = ? AND article_id = ?");
        $stmt->execute([$ip, $articleId]);
        
        // 插入新记录
        $stmt = $this->db->getPdo()->prepare("INSERT INTO like_logs (ip, article_id, type) VALUES (?, ?, ?)");
        $stmt->execute([$ip, $articleId, $type]);
    }
    
    public function isIPRateLimited($ip, $articleId) {
        // 1小时内同一IP同一文章只能投票一次
        $stmt = $this->db->getPdo()->prepare("SELECT COUNT(*) FROM like_logs WHERE ip = ? AND article_id = ? AND created_at > datetime('now', '-1 hour')");
        $stmt->execute([$ip, $articleId]);
        return $stmt->fetchColumn() > 0;
    }
    
    public function create($data) {
        $stmt = $this->db->getPdo()->prepare("
            INSERT INTO articles (title, content, summary, category_id, password) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['title'],
            $data['content'],
            $data['summary'],
            $data['category_id'],
            !empty($data['password']) ? $data['password'] : null
        ]);
        return $this->db->getPdo()->lastInsertId();
    }
    
    public function update($id, $data) {
        $stmt = $this->db->getPdo()->prepare("
            UPDATE articles 
            SET title = ?, content = ?, summary = ?, category_id = ?, password = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        $stmt->execute([
            $data['title'],
            $data['content'],
            $data['summary'],
            $data['category_id'],
            !empty($data['password']) ? $data['password'] : null,
            $id
        ]);
    }
    
    public function delete($id) {
        $stmt = $this->db->getPdo()->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    public function getPdo() {
        return $this->db->getPdo();
    }
}

<?php
require_once __DIR__ . '/config.php';

class Database {
    private $pdo;
    
    public function __construct() {
        $this->pdo = new PDO('sqlite:' . DB_PATH);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_TIMEOUT, 30000); // 30秒超时
        $this->pdo->exec('PRAGMA busy_timeout = 30000');
        $this->pdo->exec('PRAGMA journal_mode = WAL'); // 提高并发性能
        $this->pdo->exec('PRAGMA synchronous = NORMAL');
        $this->init();
    }
    
    private function init() {
        // 创建分类表
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // 创建文章表（加入 password 和 dislikes 字段）
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS articles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                content TEXT NOT NULL,
                summary TEXT,
                category_id INTEGER,
                views INTEGER DEFAULT 0,
                likes INTEGER DEFAULT 0,
                dislikes INTEGER DEFAULT 0,
                password TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (category_id) REFERENCES categories(id)
            )
        ");
        
        // 检查并添加 dislikes 字段（兼容旧版数据库）
        try {
            $this->pdo->exec("ALTER TABLE articles ADD COLUMN dislikes INTEGER DEFAULT 0");
        } catch (Exception $e) {
            // 字段已存在，忽略
        }
        
        // 创建管理员表
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // 检查是否有管理员，没有则创建
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM admins");
        if ($stmt->fetchColumn() == 0) {
            $hashed = password_hash('admin123', PASSWORD_DEFAULT);
            $this->pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)")
                      ->execute(['admin', $hashed]);
        }
        
        // 创建系统设置表
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // 初始化默认设置
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM settings");
        if ($stmt->fetchColumn() == 0) {
            $this->pdo->prepare("INSERT INTO settings (key, value) VALUES (?, ?)")
                      ->execute(['blog_name', '我的博客']);
        }
        
        // 检查是否有分类，没有则创建
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM categories");
        if ($stmt->fetchColumn() == 0) {
            $this->pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)")
                      ->execute(['默认分类', 'default']);
        }
        
        // 检查并更新 like_logs 表（添加 type 字段）
        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS like_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    ip TEXT NOT NULL,
                    article_id INTEGER NOT NULL,
                    type TEXT NOT NULL DEFAULT 'like',
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
            // 尝试添加 type 字段（兼容旧版）
            $this->pdo->exec("ALTER TABLE like_logs ADD COLUMN type TEXT NOT NULL DEFAULT 'like'");
        } catch (Exception $e) {
            // 字段已存在，忽略
        }
        
        // 检查是否有文章，没有则创建示例
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM articles");
        if ($stmt->fetchColumn() == 0) {
            $sampleTitle = '欢迎来到我的博客';
            $sampleContent = "# 欢迎！\n\n这是我的个人博客，使用 Layui + PHP + SQLite 开发，采用微信风格设计。\n\n## 主要功能\n\n- 文章列表展示\n- Markdown 文章渲染\n- 分类管理\n- 文章密码保护\n- 点赞功能\n\n祝你阅读愉快！";
            $this->pdo->prepare("INSERT INTO articles (title, content, summary, category_id) VALUES (?, ?, ?, 1)")
                      ->execute([$sampleTitle, $sampleContent, '这是我的个人博客，使用 Layui + PHP + SQLite 开发']);
        }
    }
    
    public function getPdo() {
        return $this->pdo;
    }
}

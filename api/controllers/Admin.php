<?php
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Category.php';

class AdminController {
    private $adminModel;
    private $articleModel;
    private $categoryModel;
    
    public function __construct() {
        $this->adminModel = new AdminModel();
        $this->articleModel = new ArticleModel();
        $this->categoryModel = new CategoryModel();
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => '请使用POST'], 400);
            return;
        }
        $username = isset($_POST['username']) ? $_POST['username'] : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        if ($this->adminModel->login($username, $password)) {
            $this->json(['success' => true]);
        } else {
            $this->json(['error' => '用户名或密码错误'], 401);
        }
    }
    
    public function logout() {
        $this->adminModel->logout();
        $this->json(['success' => true]);
    }
    
    public function check() {
        $this->json(['logged_in' => $this->adminModel->isLoggedIn()]);
    }
    
    private function requireAuth() {
        if (!$this->adminModel->isLoggedIn()) {
            $this->json(['error' => '请先登录'], 401);
            exit;
        }
    }
    
    public function articles() {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $summary = isset($_POST['summary']) && !empty($_POST['summary']) 
                ? $_POST['summary'] 
                : mb_substr(strip_tags($_POST['content']), 0, 200);
            $data = [
                'title' => $_POST['title'],
                'content' => $_POST['content'],
                'summary' => $summary,
                'category_id' => (int)$_POST['category_id'],
                'password' => isset($_POST['password']) ? $_POST['password'] : null
            ];
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                $this->articleModel->update((int)$_POST['id'], $data);
            } else {
                $this->articleModel->create($data);
            }
            $this->json(['success' => true]);
        } else {
            $articles = $this->articleModel->getAll(1, 100);
            $this->json(['articles' => $articles]);
        }
    }
    
    public function articleDetail() {
        $this->requireAuth();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $article = $this->articleModel->getById($id);
        if (!$article) {
            $this->json(['error' => '文章不存在'], 404);
            return;
        }
        $this->json(['article' => $article]);
    }
    
    public function deleteArticle() {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => '请使用POST'], 400);
            return;
        }
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $this->articleModel->delete($id);
        $this->json(['success' => true]);
    }
    
    public function categories() {
        $this->requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = isset($_POST['do']) ? $_POST['do'] : 'create';
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            
            if ($action === 'delete' && $id > 0) {
                $this->categoryModel->delete($id);
            } else {
                $name = $_POST['name'];
                $slug = $_POST['slug'];
                if ($action === 'update' && $id > 0) {
                    $this->categoryModel->update($id, $name, $slug);
                } else {
                    $this->categoryModel->create($name, $slug);
                }
            }
            $this->json(['success' => true]);
        } else {
            $categories = $this->categoryModel->getAll();
            $this->json(['categories' => $categories]);
        }
    }
    
    private function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

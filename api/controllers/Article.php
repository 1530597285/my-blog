<?php
require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Category.php';

class ArticleController {
    private $articleModel;
    private $categoryModel;
    
    public function __construct() {
        $this->articleModel = new ArticleModel();
        $this->categoryModel = new CategoryModel();
    }
    
    public function list() {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $articles = $this->articleModel->getAll($page);
        foreach ($articles as &$a) {
            unset($a['content']);
            unset($a['password']);
        }
        $this->json(['articles' => $articles]);
    }
    
    public function get() {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $article = $this->articleModel->getById($id);
        if (!$article) {
            $this->json(['error' => '文章不存在'], 404);
            return;
        }
        
        if (!empty($article['password'])) {
            $enteredPassword = isset($_POST['password']) ? $_POST['password'] : (isset($_GET['password']) ? $_GET['password'] : '');
            if ($enteredPassword !== $article['password']) {
                $this->json([
                    'need_password' => true,
                    'title' => $article['title'],
                    'category_name' => $article['category_name'],
                    'created_at' => $article['created_at']
                ]);
                return;
            }
        }
        
        $this->articleModel->incrementViews($id);
        unset($article['password']);
        $this->json(['article' => $article]);
    }
    
    public function byCategory() {
        $slug = isset($_GET['cat']) ? $_GET['cat'] : '';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $category = $this->categoryModel->getBySlug($slug);
        if (!$category) {
            $this->json(['error' => '分类不存在'], 404);
            return;
        }
        $articles = $this->articleModel->getByCategory($slug, $page);
        foreach ($articles as &$a) {
            unset($a['content']);
            unset($a['password']);
        }
        $this->json(['category' => $category, 'articles' => $articles]);
    }
    
    public function categoryArticles() {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $category = $this->categoryModel->getById($id);
        if (!$category) {
            $this->json(['error' => '分类不存在'], 404);
            return;
        }
        $articles = $this->articleModel->getByCategoryId($id);
        foreach ($articles as &$a) {
            unset($a['content']);
            unset($a['password']);
        }
        $this->json(['category' => $category, 'articles' => $articles]);
    }
    
    public function like() {
        $this->vote('like');
    }
    
    public function dislike() {
        $this->vote('dislike');
    }
    
    public function vote($type) {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $ip = $this->getClientIP();
        
        // 检查文章是否存在
        $article = $this->articleModel->getById($id);
        if (!$article) {
            $this->json(['error' => '文章不存在'], 404);
            return;
        }
        
        // 检查IP限流（1小时内同IP同文章只能投票1次）
        if ($this->articleModel->isIPRateLimited($ip, $id)) {
            $this->json([
                'error' => '操作太频繁，请稍后再试',
                'likes' => $article['likes'],
                'dislikes' => $article['dislikes']
            ], 429);
            return;
        }
        
        // 检查是否已经投过票
        $existingVote = $this->articleModel->getVoteStatus($ip, $id);
        
        // 如果已经投过票
        $this->articleModel->recordVote($ip, $id, $type);
        
        // 更新计数（需要重新获取文章数据
        $article = $this->articleModel->getById($id);
        
        // 如果是点赞
        if ($type === 'like') {
            // 如果之前没有投过不支持，先减少 dislike
            if ($existingVote === 'dislike') {
                // 更新 dislike 计数
                $this->articleModel->getPdo()->exec("UPDATE articles SET dislikes = dislikes - 1 WHERE id = $id AND dislikes > 0");
            }
            $this->articleModel->incrementLikes($id);
        } else {
            // 如果之前投过支持，先减少 like
            if ($existingVote === 'like') {
                $this->articleModel->getPdo()->exec("UPDATE articles SET likes = likes - 1 WHERE id = $id AND likes > 0");
            }
            $this->articleModel->incrementDislikes($id);
        }
        
        // 重新获取最新计数
        $article = $this->articleModel->getById($id);
        
        $this->json([
            'success' => true,
            'likes' => $article['likes'],
            'dislikes' => $article['dislikes'],
            'vote_type' => $type
        ]);
    }
    
    private function getClientIP() {
        $ip = '';
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return trim($ip);
    }
    
    private function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

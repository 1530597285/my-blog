<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/controllers/Article.php';
require_once __DIR__ . '/controllers/Category.php';
require_once __DIR__ . '/controllers/Admin.php';
require_once __DIR__ . '/controllers/Settings.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    switch ($action) {
        case 'articles':
            (new ArticleController())->list();
            break;
        case 'article':
            (new ArticleController())->get();
            break;
        case 'categories':
            (new CategoryController())->list();
            break;
        case 'articles_by_category':
        case 'articles_by_cat':
            (new ArticleController())->byCategory();
            break;
        case 'category_articles':
            (new ArticleController())->categoryArticles();
            break;
        case 'like':
            (new ArticleController())->like();
            break;
        case 'dislike':
            (new ArticleController())->dislike();
            break;
        case 'admin_login':
            (new AdminController())->login();
            break;
        case 'admin_logout':
            (new AdminController())->logout();
            break;
        case 'admin_check':
            (new AdminController())->check();
            break;
        case 'admin_articles':
            (new AdminController())->articles();
            break;
        case 'admin_article_detail':
            (new AdminController())->articleDetail();
            break;
        case 'admin_delete_article':
            (new AdminController())->deleteArticle();
            break;
        case 'admin_categories':
            (new AdminController())->categories();
            break;
        case 'settings':
            (new SettingsController())->get();
            break;
        case 'admin_settings':
            (new SettingsController())->admin();
            break;
        default:
            echo json_encode(['error' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

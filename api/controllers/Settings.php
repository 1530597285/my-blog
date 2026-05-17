<?php
require_once __DIR__ . '/../models/Settings.php';

class SettingsController {
    private $settingsModel;
    
    public function __construct() {
        $this->settingsModel = new SettingsModel();
    }
    
    public function get() {
        $settings = $this->settingsModel->getAll();
        $this->json(['settings' => $settings]);
    }
    
    public function admin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            $this->json(['error' => '请先登录'], 401);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $key = isset($_POST['key']) ? $_POST['key'] : '';
            $value = isset($_POST['value']) ? $_POST['value'] : '';
            
            if (empty($key)) {
                $this->json(['error' => '参数错误'], 400);
                return;
            }
            
            $this->settingsModel->set($key, $value);
            $this->json(['success' => true]);
        } else {
            $settings = $this->settingsModel->getAll();
            $this->json(['settings' => $settings]);
        }
    }
    
    private function json($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

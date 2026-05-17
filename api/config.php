<?php
// 配置文件
define('DB_PATH', __DIR__ . '/../data/blog.db');
define('SITE_TITLE', '我的个人博客');
define('DEFAULT_CATEGORY', '默认分类');

// 错误报告
error_reporting(E_ALL & ~E_NOTICE);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

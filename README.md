# 个人博客系统

基于 Layui + PHP + SQLite 开发的简约微信风格博客系统。

## 功能特性

- ✅ 前台：首页、文章详情、分类、关于页面
- ✅ 后台：文章管理、分类管理、登录认证
- ✅ 文章密码保护功能
- ✅ Markdown 渲染
- ✅ 点赞、阅读统计
- ✅ 移动端微信风格设计

## 安装部署

### 环境要求

- PHP 7.0+
- SQLite 3
- Web 服务器（Apache/Nginx 等）

### 快速开始

1. 将项目上传到 Web 目录
2. 确保 `data` 目录可写（755 或 777 权限）
3. 访问 `index.html` 即可

### 默认账号

- 后台地址：`admin/login.html`
- 账号：admin
- 密码：admin123

## 目录结构

```
blog/
├── api/              # 后端 API
│   ├── controllers/  # 控制器
│   ├── models/       # 数据模型
│   ├── config.php    # 配置
│   ├── database.php  # 数据库
│   └── index.php     # API 入口
├── admin/            # 后台管理
├── static/           # 静态资源
│   ├── css/
│   ├── js/
│   └── images/
├── data/             # 数据目录（自动创建 blog.db）
├── index.html        # 前台首页
├── article.html      # 文章详情
├── category.html     # 分类页
└── about.html        # 关于页
```

## 开发说明

数据库会在首次访问时自动初始化并创建示例数据。

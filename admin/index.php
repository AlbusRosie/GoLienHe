<?php
// Tắt hiển thị lỗi để tránh lỗi JSON
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';
require_once '../config/config.php';
require_once '../models/Category.php';
require_once '../models/Product.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$categoryModel = new Category($pdo);
$productModel = new Product($pdo);

// Xử lý xóa sản phẩm
if (isset($_GET['delete_product']) && is_numeric($_GET['delete_product'])) {
    $productModel->delete($_GET['delete_product']);
    header('Location: index.php?success=product_deleted');
    exit;
}

// Xử lý xóa danh mục
if (isset($_GET['delete_category']) && is_numeric($_GET['delete_category'])) {
    $categoryModel->delete($_GET['delete_category']);
    header('Location: index.php?success=category_deleted');
    exit;
}

// Xử lý thêm/sửa danh mục
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_category':
                $categoryModel->create([
                    'name' => $_POST['name'],
                    'description' => $_POST['description'] ?? ''
                ]);
                header('Location: index.php?success=category_added');
                exit;
                
            case 'edit_category':
                $categoryModel->update($_POST['id'], [
                    'name' => $_POST['name'],
                    'description' => $_POST['description'] ?? ''
                ]);
                header('Location: index.php?success=category_updated');
                exit;
        }
    }
}

// Lấy thống kê
$stats = [];

// Tổng số sản phẩm
$stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'");
$stats['total_products'] = $stmt->fetchColumn();

// Tổng số danh mục
$stmt = $pdo->query("SELECT COUNT(*) FROM categories");
$stats['total_categories'] = $stmt->fetchColumn();

// Lấy danh sách danh mục
$categories = $categoryModel->getAll(null); // Lấy tất cả danh mục, không lọc status

// Phân trang sản phẩm
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Phân trang danh mục
$category_page = isset($_GET['category_page']) ? (int)$_GET['category_page'] : 1;
$category_limit = 10;
$category_offset = ($category_page - 1) * $category_limit;

$product_search = isset($_GET['product_search']) ? trim($_GET['product_search']) : '';
$category_search = isset($_GET['category_search']) ? trim($_GET['category_search']) : '';

// Lấy danh sách sản phẩm
if ($product_search !== '') {
    $products = $productModel->search($product_search, $limit, $offset);
    $total_products = $productModel->countSearch($product_search);
} else {
    $products = $productModel->getAll(null, $limit, $offset);
    $total_products = $productModel->count();
}
$total_pages = ceil($total_products / $limit);

// Lấy danh sách danh mục
if ($category_search !== '') {
    $categories = $categoryModel->search($category_search, $category_limit, $category_offset);
    $total_categories = $categoryModel->countSearch($category_search);
} else {
    $categories = $categoryModel->getAll(null, $category_limit, $category_offset);
    $total_categories = $categoryModel->count();
}
$category_total_pages = ceil($total_categories / $category_limit);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 0.25rem;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        .header-container {
            background-color: white;
            border-radius: 12px;
            padding: 20px 30px;
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .left-section {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .greeting {
            font-size: 28px;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .wave-emoji {
            font-size: 32px;
            animation: wave 2s infinite;
        }

        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(20deg); }
            75% { transform: rotate(-20deg); }
        }

        .subtitle {
            font-size: 16px;
            color: #7f8c8d;
            font-weight: 400;
        }

        .right-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .search-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-input {
            width: 300px;
            padding: 12px 16px 12px 50px;
            border: 2px solid #e1e8ed;
            border-radius: 25px;
            font-size: 15px;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
            outline: none;
        }

        .search-input:focus {
            border-color: #3498db;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .search-input::placeholder {
            color: #95a5a6;
            font-style: italic;
        }

        .search-icon {
            position: absolute;
            left: 16px;
            width: 20px;
            height: 20px;
            color: #95a5a6;
            pointer-events: none;
        }

        .notification-icon {
            width: 24px;
            height: 24px;
            color: #7f8c8d;
            cursor: pointer;
            transition: color 0.3s ease;
            position: relative;
        }

        .notification-icon:hover {
            color: #3498db;
        }

        .notification-dot {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 8px;
            height: 8px;
            background-color: #e74c3c;
            border-radius: 50%;
            border: 2px solid white;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .stats-row {
            display: flex;
            gap: 20px;
            margin-bottom: 2rem;
        }

        .stats-card-wrapper {
            flex: 1;
            min-width: 0; /* Allows flex items to shrink below their content size */
        }

        .mb-4 {
            margin-bottom: 1.5rem;
        }

        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            /* height: auto; */
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.12);
        }

        .card-body {
            padding: 20px;
        }

        .card-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            padding: 16px 24px;
            border-radius: 16px 16px 0 0;
        }

        .card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
        }

        .card-header .fas {
            margin-right: 8px;
        }

        /* Stats Cards Styling */
        .stats-card {
            position: relative;
            overflow: hidden;
        }

        .stats-card.products {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stats-card.orders {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stats-card.revenue {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stats-card.categories {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        
        .stats-card.detail-categories {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: -20px;
            right: -20px;
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            opacity: 0.5;
        }

        .stats-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            opacity: 0.3;
        }

        .stats-card .card-body {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            padding: 20px;
        }

        .stats-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .stats-text {
            flex: 1;
        }

        .stats-icon {
            flex-shrink: 0;
            margin-left: 15px;
        }

        .text-xs {
            font-size: 0.7rem;
            letter-spacing: 0.5px;
        }

        .font-weight-bold {
            font-weight: 700;
        }

        .text-white-50 {
            color: rgba(255, 255, 255, 0.7);
        }

        .text-white {
            color: white;
        }

        .text-uppercase {
            text-transform: uppercase;
        }

        .mb-1 {
            margin-bottom: 0.25rem;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .h5 {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .fa-2x {
            font-size: 2em;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
            border-top: 1px solid #e9ecef;
        }

        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }

        .bg-success { background-color: #28a745; color: white; }
        .bg-warning { background-color: #ffc107; color: black; }
        .bg-danger { background-color: #dc3545; color: white; }
        .bg-info { background-color: #17a2b8; color: white; }
        .bg-primary { background-color: #007bff; color: white; }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: #007bff;
            color: white;
        }

        .btn-primary:hover {
            background-color: #0056b3;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: #6c757d;
        }

        /* Contact Items */
        .d-flex {
            display: flex;
        }

        .align-items-start {
            align-items: flex-start;
        }

        .flex-shrink-0 {
            flex-shrink: 0;
        }

        .flex-grow-1 {
            flex-grow: 1;
        }

        .ms-3 {
            margin-left: 1rem;
        }

        .mb-3 {
            margin-bottom: 1rem;
        }

        .rounded-circle {
            border-radius: 50%;
        }

        .d-flex.align-items-center.justify-content-center {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .contact-item {
            padding-bottom: 16px;
            border-bottom: 1px solid #e9ecef;
            margin-bottom: 16px;
        }

        .contact-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .contact-item h6 {
            margin: 0 0 4px 0;
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
        }

        .contact-item p {
            margin: 0 0 4px 0;
            font-size: 12px;
            color: #6c757d;
        }

        .contact-item small {
            font-size: 11px;
            color: #adb5bd;
        }

        .small {
            font-size: 0.875rem;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -15px;
        }

        .col-lg-8 {
            flex: 0 0 66.666667%;
            max-width: 66.666667%;
            padding: 0 15px;
        }

        .col-lg-4 {
            flex: 0 0 33.333333%;
            max-width: 33.333333%;
            padding: 0 15px;
        }
         /* Custom scrollbar tooltip for bar chart */
        .bar-group {
            position: relative;
            cursor: pointer;
        }
        .tooltip {
            position: absolute;
            top: -2rem;
            left: 50%;
            transform: translateX(-50%);
            background: #1e293b; /* Tailwind slate-800 */
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            white-space: nowrap;
            pointer-events: none;
            user-select: none;
            opacity: 0;
            transition: opacity 0.15s ease-in-out;
            z-index: 10;
        }
        .bar-group:hover .tooltip {
            opacity: 1;
        }
        .bar {
            transition: opacity 0.3s ease;
        }

        .review-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 12px;
            border: 2px solid #eee;
        }
        .review-card {
            text-align: center;
            padding: 32px 16px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        }





        
    </style>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">
                            <i class="fas fa-tree me-2"></i>Admin Panel
                        </h4>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contacts.php">
                                <i class="fas fa-envelope me-2"></i>Liên hệ
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="../index.php">
                                <i class="fas fa-home me-2"></i>Về trang chủ
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Đăng xuất
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                
                <!-- <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">Xuất báo cáo</button>
                        </div>
                    </div>
                </div> -->

                <div class="header-container">
                    <div class="left-section">
                        <div class="greeting">
                            Hello Admin
                            <span class="wave-emoji">👋</span>
                        </div>
                        <div class="subtitle">
                            QUẢN LÝ HỆ THỐNG
                        </div>
                    </div>
                    
                    <?php if(isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show position-absolute" style="top: 20px; right: 20px; z-index: 1000;" role="alert">
                            <?php 
                            switch($_GET['success']) {
                                case 'product_deleted':
                                    echo 'Đã xóa sản phẩm thành công!';
                                    break;
                                case 'category_deleted':
                                    echo 'Đã xóa danh mục thành công!';
                                    break;
                                case 'category_added':
                                    echo 'Đã thêm danh mục thành công!';
                                    break;
                                case 'category_updated':
                                    echo 'Đã cập nhật danh mục thành công!';
                                    break;
                            }
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Stats Cards -->
                <div class="dashboard-container">
                    <!-- Stats Cards Row -->
                    <div class="stats-row">
                        <div class="stats-card-wrapper">
                            <div class="card stats-card products border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="stats-content">
                                        <div class="stats-text">
                                            <div class="text-xs font-weight-bold text-white-50 text-uppercase mb-1">
                                                Sản phẩm
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-white">
                                                <?php echo number_format($stats['total_products']); ?>
                                            </div>
                                        </div>
                                        <div class="stats-icon">
                                            <i class="fas fa-box fa-2x text-white-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>



                        <div class="stats-card-wrapper">
                            <div class="card stats-card categories border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="stats-content">
                                        <div class="stats-text">
                                            <div class="text-xs font-weight-bold text-white-50 text-uppercase mb-1">
                                                Danh mục
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-white">
                                                <?php echo number_format($stats['total_categories']); ?>
                                            </div>
                                        </div>
                                        <div class="stats-icon">
                                            <i class="fas fa-folder fa-2x text-white-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs Navigation -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <ul class="nav nav-tabs" id="adminTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab">
                                        <i class="fas fa-box me-2"></i>Sản phẩm
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab">
                                        <i class="fas fa-folder me-2"></i>Danh mục
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Tab Content -->
                    <div class="tab-content" id="adminTabsContent">
                        <!-- Tab Sản phẩm -->
                        <div class="tab-pane fade show active" id="products" role="tabpanel">
                            <div class="card shadow-sm">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="fas fa-box me-2"></i>Danh sách sản phẩm
                                    </h5>
                                    <a href="product-add.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus me-1"></i>Thêm sản phẩm
                                    </a>
                                </div>
                                <div class="card-body">
                                    <form class="mb-3" method="get" action="">
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="product_search" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($product_search); ?>">
                                            <button class="btn btn-outline-secondary" type="submit">Tìm</button>
                                        </div>
                                    </form>
                                    <?php if(empty($products)): ?>
                                        <p class="text-muted text-center">Chưa có sản phẩm nào</p>
                                        <p class="text-muted text-center small">Debug: Tổng sản phẩm trong DB: <?php echo $total_products; ?></p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Hình ảnh</th>
                                                        <th>Tên sản phẩm</th>
                                                        <th>Danh mục</th>
                                                        <th>Giá</th>
                                                        <th>Trạng thái</th>
                                                        <th>Thao tác</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($products as $product): ?>
                                                    <tr>
                                                        <td><?php echo $product['id']; ?></td>
                                                        <td>
                                                            <?php
                                                            $image = $product['image_'];
                                                            if (!$image && !empty($product['main_images'])) {
                                                                $mainImages = json_decode($product['main_images'], true);
                                                                if (is_array($mainImages) && count($mainImages) > 0) {
                                                                    // Nếu phần tử đầu là chuỗi, mới lấy
                                                                    if (is_string($mainImages[0])) {
                                                                        $image = $mainImages[0];
                                                                    }
                                                                    // Nếu là mảng, bỏ qua hoặc lấy trường 'url' nếu có
                                                                    elseif (is_array($mainImages[0]) && isset($mainImages[0]['url'])) {
                                                                        $image = $mainImages[0]['url'];
                                                                    }
                                                                }
                                                            }
                                                            if (!$image) {
                                                                // Lấy ảnh đầu tiên kiểu 'main' từ bảng product_images
                                                                $stmtImg = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND image_type = 'main' ORDER BY sort_order ASC, id ASC LIMIT 1");
                                                                $stmtImg->execute([$product['id']]);
                                                                $imgRow = $stmtImg->fetch();
                                                                if ($imgRow && !empty($imgRow['image_path'])) {
                                                                    $image = $imgRow['image_path'];
                                                                }
                                                            }
                                                            if ($image) {
                                                                if (strpos($image, '/') !== 0) {
                                                                    $image = '/go/' . ltrim($image, '/');
                                                                }
                                                            }
                                                            if ($image) {
                                                            ?>
                                                                <img src="<?php echo htmlspecialchars($image); ?>" 
                                                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                                     style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                                            <?php } else { ?>
                                                                <div style="width: 50px; height: 50px; background: #f8f9fa; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                                    <i class="fas fa-image text-muted"></i>
                                                                </div>
                                                            <?php } ?>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                        <td><?php echo htmlspecialchars($product['category_name'] ?? $product['category_id'] ?? 'N/A'); ?></td>
                                                        <td><?php echo number_format($product['price']); ?>₫</td>
                                                        <td>
                                                            <span class="badge <?php echo $product['status'] == 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                                                <?php echo $product['status'] == 'active' ? 'Hoạt động' : 'Ẩn'; ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <a href="product-edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="?delete_product=<?php echo $product['id']; ?>" 
                                                               class="btn btn-sm btn-outline-danger"
                                                               onclick="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <!-- Phân trang -->
                                        <?php if($total_pages > 1): ?>
                                        <nav aria-label="Phân trang sản phẩm" class="mt-4">
                                            <ul class="pagination justify-content-center">
                                                <?php if($page > 1): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&product_search=<?php echo htmlspecialchars($product_search); ?>">Trước</a>
                                                    </li>
                                                <?php endif; ?>
                                                
                                                <?php for($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                        <a class="page-link" href="?page=<?php echo $i; ?>&product_search=<?php echo htmlspecialchars($product_search); ?>"><?php echo $i; ?></a>
                                                    </li>
                                                <?php endfor; ?>
                                                
                                                <?php if($page < $total_pages): ?>
                                                    <li class="page-item">
                                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&product_search=<?php echo htmlspecialchars($product_search); ?>">Sau</a>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </nav>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Tab Danh mục -->
                        <div class="tab-pane fade" id="categories" role="tabpanel">
                            <div class="card shadow-sm">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="fas fa-folder me-2"></i>Danh sách danh mục
                                    </h5>
                                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                        <i class="fas fa-plus me-1"></i>Thêm danh mục
                                    </button>
                                </div>
                                <div class="card-body">
                                    <form class="mb-3" method="get" action="" id="categorySearchForm">
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="category_search" placeholder="Tìm kiếm danh mục..." value="<?php echo htmlspecialchars($category_search); ?>">
                                            <button class="btn btn-outline-secondary" type="submit">Tìm</button>
                                        </div>
                                    </form>
                                    <?php if(empty($categories)): ?>
                                        <p class="text-muted text-center">Chưa có danh mục nào</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Tên danh mục</th>
                                                        <th>Mô tả</th>
                                                        <th>Thao tác</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($categories as $category): ?>
                                                    <tr>
                                                        <td><?php echo $category['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($category['name']); ?></td>
                                                        <td><?php echo htmlspecialchars($category['description'] ?? ''); ?></td>
                                                        <td>
                                                            <button type="button" class="btn btn-sm btn-outline-primary me-1" 
                                                                    onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>', '<?php echo htmlspecialchars($category['description'] ?? ''); ?>')">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <a href="?delete_category=<?php echo $category['id']; ?>" 
                                                               class="btn btn-sm btn-outline-danger"
                                                               onclick="return confirm('Bạn có chắc muốn xóa danh mục này?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <!-- Phân trang Danh mục -->
                                    <?php if($category_total_pages > 1): ?>
                                    <nav aria-label="Phân trang danh mục" class="mt-4">
                                        <ul class="pagination justify-content-center">
                                            <?php if($category_page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?category_page=<?php echo $category_page - 1; ?>&category_search=<?php echo htmlspecialchars($category_search); ?>#categories">Trước</a>
                                                </li>
                                            <?php endif; ?>
                                            <?php for($i = max(1, $category_page - 2); $i <= min($category_total_pages, $category_page + 2); $i++): ?>
                                                <li class="page-item <?php echo $i == $category_page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?category_page=<?php echo $i; ?>&category_search=<?php echo htmlspecialchars($category_search); ?>#categories"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            <?php if($category_page < $category_total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?category_page=<?php echo $category_page + 1; ?>&category_search=<?php echo htmlspecialchars($category_search); ?>#categories">Sau</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>


            </main>
        </div>
    </div>

    <!-- Modal Thêm/Sửa Danh mục -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalTitle">Thêm danh mục</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="categoryForm" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="categoryAction" value="add_category">
                        <input type="hidden" name="id" id="categoryId">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label">Tên danh mục</label>
                            <input type="text" class="form-control" id="categoryName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoryDescription" class="form-label">Mô tả</label>
                            <textarea class="form-control" id="categoryDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary">Lưu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    
    <script>
    // Hàm sửa danh mục
    function editCategory(id, name, description) {
        document.getElementById('categoryModalTitle').textContent = 'Sửa danh mục';
        document.getElementById('categoryAction').value = 'edit_category';
        document.getElementById('categoryId').value = id;
        document.getElementById('categoryName').value = name;
        document.getElementById('categoryDescription').value = description;
        new bootstrap.Modal(document.getElementById('addCategoryModal')).show();
    }
    // Reset form khi đóng modal
    if (document.getElementById('addCategoryModal')) {
        document.getElementById('addCategoryModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('categoryModalTitle').textContent = 'Thêm danh mục';
            document.getElementById('categoryAction').value = 'add_category';
            document.getElementById('categoryForm').reset();
        });
    }

    document.getElementById('categorySearchForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const params = new URLSearchParams(new FormData(this)).toString();
        window.location = '?' + params + '#categories';
    });
    document.addEventListener('DOMContentLoaded', function () {
        if (window.location.hash) {
            var tabTrigger = document.querySelector('button[data-bs-target="' + window.location.hash + '"]');
            if (tabTrigger) {
                var tab = new bootstrap.Tab(tabTrigger);
                tab.show();
            }
        }
    });
    </script>

</body>
</html> 
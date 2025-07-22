<?php
// Xử lý bộ lọc
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : '';
$sale_filter = isset($_GET['sale']) ? (int)$_GET['sale'] : '';
$featured_filter = isset($_GET['featured']) ? (int)$_GET['featured'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : '';
$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Xây dựng query
$where_conditions = ["p.status = 'active'"];
$params = [];

if ($category_filter) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category_filter;
}

if ($sale_filter) {
    $where_conditions[] = "p.sale IS NOT NULL AND p.sale > 0";
}

if ($featured_filter) {
    $where_conditions[] = "p.featured = 1";
}

if ($search) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($price_min) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $price_min;
}

if ($price_max) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $price_max;
}

$where_clause = implode(" AND ", $where_conditions);

// Sắp xếp
$order_clause = match($sort) {
    'price_low' => 'ORDER BY p.price ASC',
    'price_high' => 'ORDER BY p.price DESC',
    'name' => 'ORDER BY p.name ASC',
    'sale' => 'ORDER BY p.sale DESC',
    default => 'ORDER BY p.created_at DESC'
};

// Phân trang
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Đếm tổng số sản phẩm
$count_sql = "SELECT COUNT(*) FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_products = $stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

// Lấy sản phẩm
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $where_clause 
        $order_clause 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Lấy danh mục cho filter
$stmt = $pdo->prepare("SELECT * FROM categories WHERE status = 'active' ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Lấy ảnh sản phẩm
function getProductImages($pdo, $product_id) {
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? AND image_type = 'main' ORDER BY sort_order LIMIT 1");
    $stmt->execute([$product_id]);
    $result = $stmt->fetch();
    return $result ? $result['image_path'] : 'assets/images/product-default.jpg';
}

// Format giá
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . '₫';
}

// Tính phần trăm giảm giá
function getDiscountPercent($original_price, $current_price) {
    if ($original_price > $current_price) {
        return round((($original_price - $current_price) / $original_price) * 100);
    }
    return 0;
}
?>

<style>
/* Hero Section */
.products-hero {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 30%, #fafafa 70%, #f8f9fa 100%);
    padding: 10px 0;
    position: relative;
    overflow: hidden;
}

.products-hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="0.3" fill="%23000" opacity="0.02"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    pointer-events: none;
}

.products-hero-content {
    position: relative;
    z-index: 2;
    padding: 0 0;
}

.products-badge {
    display: inline-block;
    background: #1a1a1a;
    color: white;
    padding: 0.8rem 1.5rem;
    border-radius: 2px;
    font-size: 0.7rem;
    font-weight: 600;
    margin-bottom: 2.5rem;
    text-transform: uppercase;
    letter-spacing: 2px;
    border-left: 3px solid #ff6b35;
}

.products-title {
    font-family: 'Playfair Display', serif;
    font-size: 4.5rem;
    font-weight: 300;
    color: #1a1a1a;
    margin-bottom: 1rem;
    line-height: 1.1;
    letter-spacing: -2px;
}

.products-subtitle {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 400;
    color: #666;
    margin-bottom: 2.5rem;
    letter-spacing: 1px;
}

.products-description {
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 2.5rem;
    font-weight: 300;
    line-height: 1.8;
    letter-spacing: 0.5px;
}

.products-features {
    margin-top: 2.5rem;
}

.products-feature-item {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
    font-size: 1rem;
    color: #1a1a1a;
    font-weight: 400;
    letter-spacing: 0.3px;
}

.products-feature-item i {
    font-size: 1.1rem;
    margin-right: 0.8rem;
    color: #ff6b35;
}

.products-feature-item span {
    letter-spacing: 0.2px;
}

.products-image-container {
    position: relative;
    border-radius: 0;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
}

.products-image {
    width: 100%;
    height: 600px;
    object-fit: cover;
}

/* Products Section */
.products-section {
    background: #ffffff;
    padding: 80px 0;
    font-family: 'Playfair Display', serif;
}

.products-container {
    background: #ffffff;
    border-radius: 0;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    border: 1px solid #f0f0f0;
    overflow: hidden;
    margin-top: -30px;
    position: relative;
    z-index: 10;
}

/* Filter Section */
.filter-section {
    padding: 3rem;
    background: #fafafa;
    border-bottom: 1px solid #e5e5e5;
}

.filter-title {
    font-size: 2rem;
    font-weight: 400;
    color: #1a1a1a;
    margin-bottom: 0.8rem;
    letter-spacing: -0.5px;
}

.filter-subtitle {
    font-size: 1rem;
    color: #666;
    margin-bottom: 2rem;
    font-weight: 300;
    line-height: 1.5;
}

.filter-form label {
    font-weight: 500;
    color: #1a1a1a;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.filter-form .form-control {
    border-radius: 0;
    border: 1px solid #d1d1d1;
    font-size: 0.9rem;
    padding: 0.8rem 1rem;
    margin-bottom: 1.2rem;
    transition: all 0.3s ease;
    background: #ffffff;
    font-family: inherit;
}

.filter-form .form-control:focus {
    border-color: #ff6b35;
    box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
    outline: none;
}

.filter-form .form-select {
    border-radius: 0;
    border: 1px solid #d1d1d1;
    font-size: 0.9rem;
    padding: 0.8rem 1rem;
    margin-bottom: 1.2rem;
    transition: all 0.3s ease;
    background: #ffffff;
    font-family: inherit;
}

.filter-form .form-select:focus {
    border-color: #ff6b35;
    box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
    outline: none;
}

.filter-form .form-check-input {
    width: 1rem;
    height: 1rem;
    margin-right: 0.6rem;
    border: 1px solid #d1d1d1;
    border-radius: 0;
}

.filter-form .form-check-input:checked {
    background-color: #ff6b35;
    border-color: #ff6b35;
}

.filter-form .form-check-label {
    font-size: 0.9rem;
    color: #1a1a1a;
    font-weight: 400;
}

.filter-form .btn-primary {
    background: #1a1a1a;
    border: none;
    border-radius: 0;
    font-size: 1rem;
    font-weight: 500;
    padding: 0.8rem 2rem;
    transition: all 0.3s ease;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    position: relative;
    overflow: hidden;
    font-family: inherit;
    width: 100%;
}

.filter-form .btn-primary:hover {
    background: #1a1a1a;
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(26, 26, 26, 0.2);
}

.filter-form .btn-outline-secondary {
    border-radius: 0;
    border: 1px solid #d1d1d1;
    font-size: 0.9rem;
    font-weight: 500;
    padding: 0.8rem 1.5rem;
    transition: all 0.3s ease;
    background: #ffffff;
    color: #666;
    font-family: inherit;
    width: 100%;
    margin-top: 0.8rem;
}

.filter-form .btn-outline-secondary:hover {
    border-color: #ff6b35;
    color: #ff6b35;
    background: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 5px 25px rgba(255, 107, 53, 0.1);
}

/* Products Grid Section */
.products-grid-section {
    padding: 3rem;
    background: #ffffff;
    color: #1a1a1a;
    position: relative;
}

.products-grid-content {
    position: relative;
    z-index: 2;
}

.products-grid-title {
    font-size: 3rem;
    font-weight: 300;
    margin-bottom: 0.8rem;
    letter-spacing: -1px;
    color: #1a1a1a;
}

.products-grid-subtitle {
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 2rem;
    font-weight: 300;
    line-height: 1.8;
    letter-spacing: 0.5px;
}

.products-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 0;
    border: 1px solid #f0f0f0;
}

.products-count {
    font-size: 1rem;
    color: #666;
    font-weight: 300;
}

.view-buttons {
    display: flex;
    gap: 0.8rem;
}

.view-btn {
    width: 40px;
    height: 40px;
    border-radius: 0;
    background: #ffffff;
    border: 1px solid #d1d1d1;
    color: #666;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    transition: all 0.3s ease;
    text-decoration: none;
}

.view-btn:hover,
.view-btn.active {
    background: #ff6b35;
    border-color: #ff6b35;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 5px 25px rgba(255, 107, 53, 0.2);
}

/* Product Cards - Giống như trang home */
.product-card {
    background: white;
    border-radius: 0;
    overflow: hidden;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    transition: box-shadow 0.3s ease;
    height: 100%;
    border: 1px solid #f0f0f0;
}

.product-card:hover {
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}

.product-link {
    text-decoration: none;
    color: inherit;
    display: block;
    height: 100%;
}

.product-link:hover {
    text-decoration: none;
    color: inherit;
}

.product-image {
    position: relative;
    height: 300px;
    overflow: hidden;
    background: #f8f9fa;
    border-radius: 0;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
    border-radius: 0;
    margin: 0;
    padding: 0;
}

.product-card:hover .product-image img {
    opacity: 0.9;
}

.discount-badge {
    position: absolute;
    top: 20px;
    left: 20px;
    background: #1a1a1a;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.featured-badge {
    position: absolute;
    margin-right: 24px;
    top: 20px;
    right: 20px;
    background: #ffc107;
    color: #1a1a1a;
    padding: 0.5rem 1rem;
    border-radius: 0;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.product-info {
    padding: 2rem;
}

.product-name {
    font-size: 1.1rem;
    font-weight: 400;
    color: #1a1a1a;
    margin-bottom: 1.2rem;
    line-height: 1.5;
    letter-spacing: 0.2px;
    font-family: 'Playfair Display', serif;
    min-height: 48px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

.product-description {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 1rem;
    line-height: 1.6;
    font-weight: 300;
}

.product-details {
    margin-bottom: 1rem;
}

.product-detail-item {
    display: flex;
    align-items: center;
    margin-bottom: 0.5rem;
    font-size: 0.8rem;
    color: #666;
    font-weight: 300;
}

.product-detail-item i {
    width: 16px;
    margin-right: 0.6rem;
    color: #ff6b35;
}


.current-price {
    font-size: 1.4rem;
    font-weight: 400;
    color: #1a1a1a;
    letter-spacing: -0.5px;
}

.original-price {
    font-size: 1rem;
    color: #999;
    text-decoration: line-through;
    margin-left: 1rem;
    font-weight: 300;
}

.product-sales {
    font-size: 0.75rem;
    color: #666;
    font-weight: 300;
    letter-spacing: 1px;
    text-transform: uppercase;
}

/* Pagination */
.pagination-section {
    padding: 2rem 3rem;
    background: #f8f9fa;
    border-top: 1px solid #e5e5e5;
}

.pagination {
    justify-content: center;
    gap: 0.4rem;
}

.page-link {
    border-radius: 0;
    border: 1px solid #d1d1d1;
    background: #ffffff;
    color: #666;
    padding: 0.6rem 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.page-link:hover {
    background: #ff6b35;
    border-color: #ff6b35;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 5px 25px rgba(255, 107, 53, 0.2);
}

.page-item.active .page-link {
    background: #ff6b35;
    border-color: #ff6b35;
    color: white;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #666;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1.5rem;
    color: #cccccc;
}

.empty-state h4 {
    font-size: 1.3rem;
    margin-bottom: 0.8rem;
    color: #1a1a1a;
}

.empty-state p {
    font-size: 1rem;
    color: #666;
}

/* List View */
.list-view .product-item {
    flex: 0 0 100%;
    max-width: 100%;
}

.list-view .product-card {
    flex-direction: row;
    align-items: stretch;
    height: auto;
    padding: 0;
    margin: 0;
    border-radius: 0;
    overflow: hidden;
}

.list-view .product-link {
    display: flex;
    flex-direction: row;
    height: auto;
    padding: 0;
    margin: 0;
    border-radius: 0;
}

.list-view .product-image {
    width: 300px;
    height: 300px;
    flex-shrink: 0;
    margin: 0;
    padding: 0;
    border-radius: 0;
}

.list-view .product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 0;
    margin: 0;
    padding: 0;
}

.list-view .product-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    padding: 2rem;
    margin: 0;
}

.list-view .product-price {
    margin-bottom: 1rem;
}

.list-view .product-details {
    margin-bottom: 0.5rem;
}

.list-view .product-description {
    margin-bottom: 1.5rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .products-title {
        font-size: 2.5rem;
    }
    
    .products-subtitle {
        font-size: 1.1rem;
    }
    
    .products-image {
        height: 350px;
    }
    
    .products-hero {
        padding: 0;
    }
    
    .products-description {
        padding-left: 12px;
        padding-right: 12px;
        text-align: left;
    }
    
    .filter-section,
    .products-grid-section,
    .pagination-section {
        padding: 1.5rem 1rem;
    }
    
    .products-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    /* Mobile List View */
    .list-view .product-card {
        flex-direction: column;
        height: auto;
    }
    
    .list-view .product-link {
        flex-direction: column;
        height: auto;
    }
    
    .list-view .product-image {
        width: 100%;
        height: 250px;
        flex-shrink: 0;
    }
    
    .list-view .product-info {
        padding: 1.5rem;
        min-height: auto;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }
    
    .list-view .product-name {
        font-size: 1.1rem;
        margin-bottom: 0.8rem;
    }
    
    .list-view .product-description {
        font-size: 0.9rem;
        margin-bottom: 1rem;
        line-height: 1.5;
    }
    
    .list-view .product-details {
        margin-bottom: 1rem;
    }
    
    .list-view .product-detail-item {
        font-size: 0.8rem;
        margin-bottom: 0.4rem;
    }
    
    .list-view .product-price {
        margin-bottom: 1rem;
    }
    
    .list-view .current-price {
        font-size: 1.3rem;
    }
    
    .list-view .original-price {
        font-size: 1rem;
    }
    
    .list-view .product-sales {
        font-size: 0.75rem;
    }
    
    .filter-form .btn-primary {
        display: block;
        margin-left: auto;
        margin-right: auto;
        width: 100%;
    }
}
.contact-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
}
.contact-modal-content {
    background-color: white;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    padding: 0;
    border-radius: 20px;
    width: 95%;
    max-width: 600px;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}
.contact-modal-header {
    background: linear-gradient(135deg, #ff6b35, #ff8c42);
    color: white;
    padding: 1.5rem 2rem 1rem 2rem;
    text-align: center;
}
.contact-modal-header h3 {
    margin: 0;
    font-size: 1.6rem;
    font-weight: 600;
    letter-spacing: -0.5px;
}
.contact-modal-body {
    padding: 1.5rem;
    max-height: calc(90vh - 120px);
    overflow-y: auto;
}
.contact-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.contact-info-block {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.2rem;
    background: linear-gradient(135deg, #fff5f2, #fff);
    border: 1px solid #ffe4d6;
    border-radius: 16px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(255, 107, 53, 0.08);
}
.contact-info-block:hover {
    background: linear-gradient(135deg, #ffe4d6, #fff5f2);
    border-color: #ff6b35;
    box-shadow: 0 8px 25px rgba(255, 107, 53, 0.15);
    transform: translateY(-2px);
}
.contact-info-icon {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, #ff6b35, #ff8c42);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.4rem;
    flex-shrink: 0;
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3);
}
.contact-info-content h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #1a1a1a;
    font-family: 'Playfair Display', serif;
    letter-spacing: 0.5px;
}
.contact-info-content p {
    margin: 0;
    color: #666;
    font-size: 0.9rem;
    line-height: 1.4;
    font-weight: 400;
}
.social-links {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}
.social-link-contact {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, #ff6b35, #ff8c42);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-decoration: none;
    font-size: 1.4rem;
    transition: all 0.3s ease;
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.3);
}
.social-link-contact:hover {
    box-shadow: 0 10px 25px rgba(255, 107, 53, 0.4);
    color: white;
    transform: translateY(-3px);
}
.social-link-contact.facebook:hover {
    background: linear-gradient(135deg, #1877f2 0%, #0d6efd 100%);
}
.social-link-contact.instagram:hover {
    background: linear-gradient(135deg, #e4405f 0%, #c13584 100%);
}
.social-link-contact.zalo:hover {
    background: linear-gradient(135deg, #0068ff 0%, #0056cc 100%);
}
.close-contact-modal {
    position: absolute;
    top: 1rem;
    right: 1.5rem;
    background: none;
    border: none;
    color: white;
    font-size: 2rem;
    cursor: pointer;
    padding: 0;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.3s ease;
    line-height: 1;
}
.close-contact-modal:hover {
    background: rgba(255,255,255,0.1);
    color: white;
}
@media (max-width: 768px) {
    .contact-modal-content {
        width: 95vw;
        max-width: 340px;
        max-height: 80vh;
        border-radius: 12px;
        padding: 0 !important;
    }
    .contact-modal-header {
        padding: 1rem 1rem 0.7rem 1rem !important;
    }
    .contact-modal-header h3 {
        font-size: 1.1rem !important;
    }
    .contact-modal-body {
        padding: 1rem !important;
    }
    .contact-info-grid {
        grid-template-columns: 1fr;
        gap: 0.8rem;
    }
    .contact-info-block {
        padding: 0.7rem !important;
        gap: 0.7rem !important;
    }
    .contact-info-icon {
        width: 36px !important;
        height: 36px !important;
        font-size: 1rem !important;
    }
    .contact-info-content h6, .contact-info-content h4 {
        font-size: 1rem !important;
    }
    .contact-info-content p, .contact-info-content a {
        font-size: 0.85rem !important;
    }
    .social-links-contact, .social-links {
        gap: 0.5rem !important;
        margin-top: 1rem !important;
        padding-top: 1rem !important;
    }
    .social-link-contact {
        width: 36px !important;
        height: 36px !important;
        font-size: 1rem !important;
    }
    .close-btn, .close-contact-modal {
        font-size: 1.3rem !important;
        width: 32px !important;
        height: 32px !important;
    }
}
/* Thêm hoặc cập nhật các style sau để đồng bộ layout */
.product-card {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #fff;
    border-radius: 0;
    overflow: hidden;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
    border: 1px solid #f0f0f0;
    transition: box-shadow 0.3s ease;
    justify-content: flex-start;
}
.product-image {
    width: 100%;
    height: 260px;
    min-height: 260px;
    max-height: 260px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 0;
    margin: 0;
    padding: 0;
}
.product-info {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    padding: 2rem 1.5rem 1.5rem 1.5rem;
    background: #fff;
}
.product-name {
    font-size: 1.1rem;
    font-weight: 400;
    color: #1a1a1a;
    margin-bottom: 1.2rem;
    line-height: 1.5;
    letter-spacing: 0.2px;
    font-family: 'Playfair Display', serif;
}
.product-description {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 1rem;
    line-height: 1.6;
    font-weight: 300;
}
.product-detail-item {
    display: flex;
    align-items: center;
    margin-bottom: 0.5rem;
    font-size: 0.8rem;
    color: #666;
    font-weight: 300;
}
.product-sales {
    font-size: 0.75rem;
    color: #666;
    font-weight: 300;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 1rem;
}
.btn.btn-primary {
    font-weight: 600;
    text-align: center;
    display: block;
    width: 100%;
    margin: 0 auto;
    margin-top: auto;
    border-radius: 0;
    padding: 14px 0;
    font-size: 1.1rem;
    background: #222;
    color: #fff;
    border: 1.5px solid #222;
    transition: all 0.2s;
    justify-content: center;
    align-items: center;
}
.btn.btn-primary:hover, .btn.btn-primary:focus {
    background: #444;
    color: #fff;
    border-color: #444;
}
.btn-contact-center {
    display: flex !important;
    justify-content: center !important;
    align-items: center !important;
    font-weight: 600 !important;
    text-align: center !important;
    width: 100%;
}
@media (max-width: 768px) {
    .product-image {
        height: 180px;
        min-height: 180px;
        max-height: 180px;
    }
    .product-info {
        padding: 1.2rem 0.7rem 1rem 0.7rem;
    }
}
</style>

<!-- Hero Section -->
<section class="products-hero">
    <div class="container">
        <div class="products-hero-content">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="products-content">
                        <div class="products-badge">Khám phá ngay</div>
                        <h1 class="products-title">Bộ sưu tập gỗ cao cấp</h1>
                        <h2 class="products-subtitle">EMCwood</h2>
                        <p class="products-description">
                            Khám phá bộ sưu tập nội thất gỗ cao cấp với thiết kế hiện đại, 
                            chất lượng đẳng cấp quốc tế. Từ gỗ tự nhiên đến gỗ công nghiệp, 
                            chúng tôi mang đến những sản phẩm hoàn hảo cho không gian sống của bạn.
                        </p>
                        <div class="products-features">
                            <div class="products-feature-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Chất lượng cao cấp</span>
                            </div>
                            <div class="products-feature-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Thiết kế hiện đại</span>
                            </div>
                            <div class="products-feature-item">
                                <i class="fas fa-check-circle"></i>
                                <span>Bảo hành chính hãng</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="products-image-container">
                        <img src="assets/uploads/product_1752552835_des_0.jpg" alt="EMCwood - Sản phẩm" class="products-image">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Products Section -->
<section class="products-section">
    <div class="container">
        <div class="products-container">
            <div class="row g-0">
                <!-- Filter Section -->
                <div class="col-lg-3">
                    <div class="filter-section">
                        <h2 class="filter-title">Bộ lọc</h2>
                        <p class="filter-subtitle">Tìm kiếm sản phẩm phù hợp với nhu cầu của bạn</p>
                        
                        <form method="GET" action="" class="filter-form">
                            <input type="hidden" name="page" value="products">
                            
                            <!-- Tìm kiếm -->
                            <div class="mb-3">
                                <label for="search">Tìm kiếm</label>
                                <input type="text" id="search" name="search" class="form-control" 
                                       placeholder="Tên sản phẩm..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        
                        <!-- Danh mục -->
                        <div class="mb-3">
                                <label for="category">Danh mục</label>
                                <select id="category" name="category" class="form-select">
                                <option value="">Tất cả danh mục</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                            
                            <!-- Khuyến mãi -->
                            <div class="mb-3">
                                <label>Khuyến mãi</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sale" value="1" 
                                           id="saleCheck" <?php echo $sale_filter ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="saleCheck">
                                        Sản phẩm giảm giá
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="featured" value="1" 
                                           id="featuredCheck" <?php echo $featured_filter ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="featuredCheck">
                                        Sản phẩm nổi bật
                                    </label>
                                </div>
                            </div>
                        
                        <!-- Khoảng giá -->
                        <div class="mb-3">
                                <label>Khoảng giá</label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="number" name="price_min" class="form-control" 
                                           placeholder="Từ" value="<?php echo $price_min; ?>">
                                </div>
                                <div class="col-6">
                                    <input type="number" name="price_max" class="form-control" 
                                           placeholder="Đến" value="<?php echo $price_max; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sắp xếp -->
                            <div class="mb-4">
                                <label for="sort">Sắp xếp</label>
                                <select id="sort" name="sort" class="form-select">
                                <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Mới nhất</option>
                                <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Giá tăng dần</option>
                                <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Giá giảm dần</option>
                                <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Tên A-Z</option>
                                    <option value="sale" <?php echo $sort == 'sale' ? 'selected' : ''; ?>>Giảm giá nhiều nhất</option>
                            </select>
                        </div>
                        
                            <button type="submit" class="btn btn-primary">
                                <span><i class="fas fa-search me-2"></i>Lọc sản phẩm</span>
                        </button>
                            
                            <?php if ($category_filter || $sale_filter || $featured_filter || $search || $price_min || $price_max): ?>
                            <a href="/go/products" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Xóa bộ lọc
                            </a>
                            <?php endif; ?>
                    </form>
            </div>
        </div>
        
                <!-- Products Grid Section -->
        <div class="col-lg-9">
                    <div class="products-grid-section">
                        <div class="products-grid-content">
                            <h2 class="products-grid-title">Sản Phẩm</h2>
                            <p class="products-grid-subtitle">Khám phá bộ sưu tập nội thất gỗ cao cấp của chúng tôi</p>
                            
            <!-- Header -->
                            <div class="products-header">
                <div>
                                    <h3 class="mb-0">Tất cả sản phẩm</h3>
                                    <p class="products-count mb-0">Tìm thấy <?php echo $total_products; ?> sản phẩm</p>
                </div>
                                <div class="view-buttons">
                                    <button class="view-btn" id="grid-view" title="Xem dạng lưới">
                        <i class="fas fa-th"></i>
                    </button>
                                    <button class="view-btn" id="list-view" title="Xem dạng danh sách">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
            
                            <!-- Products Grid -->
            <div class="row" id="products-container">
                <?php if(empty($products)): ?>
                                <div class="col-12">
                                    <div class="empty-state">
                                        <i class="fas fa-search"></i>
                                        <h4>Không tìm thấy sản phẩm</h4>
                                        <p>Hãy thử thay đổi bộ lọc để tìm sản phẩm khác</p>
                                    </div>
                </div>
                <?php else: ?>
                    <?php foreach($products as $product): ?>
                    <div class="col-md-6 col-lg-4 mb-4 product-item">
                                        <div class="product-card" data-product-id="<?php echo $product['id']; ?>">
                                            <div class="product-image">
                                                <a href="/go/product?id=<?php echo $product['id']; ?>" class="product-link" style="display:block;">
                                                    <img src="<?php echo getProductImages($pdo, $product['id']); ?>" 
                                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                                    <?php 
                                                    $discount_percent = getDiscountPercent($product['original_price'], $product['price']);
                                                    if($discount_percent > 0): 
                                                    ?>
                                                    <div class="discount-badge">-<?php echo $discount_percent; ?>%</div>
                                                    <?php endif; ?>
                                                    <?php if($product['featured']): ?>
                                                    <div class="featured-badge">
                                                        <i class="fas fa-star me-1"></i>Nổi bật
                                                    </div>
                                    <?php endif; ?>
                                </a>
                                            </div>
                                            
                                                <div class="product-info">
                                                    <h5 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h5>
                                                    <p class="product-description">
                                                        <?php echo htmlspecialchars(substr(strip_tags($product['description']), 0, 100)); ?>
                                                    </p>
                                                    
                                                    <div class="product-details">
                                                        <?php if($product['size']): ?>
                                                        <div class="product-detail-item">
                                                            <i class="fas fa-ruler-combined"></i>
                                                            <span><?php echo htmlspecialchars($product['size']); ?></span>
                                                        </div>
                                <?php endif; ?>
                                
                                                        <?php if($product['color']): ?>
                                                        <div class="product-detail-item">
                                                            <i class="fas fa-palette"></i>
                                                            <?php 
                                                            $colorList = [];
                                                            if (strpos($product['color'], '[') === 0) {
                                                                $colorList = json_decode($product['color'], true) ?: [];
                                                            } else {
                                                                $colorList = [$product['color']];
                                                            }
                                                            $colorMap = [
                                                                'Nâu tự nhiên' => '#8B4513',
                                                                'Nâu đậm' => '#654321',
                                                                'Nâu sáng' => '#D2691E',
                                                                'Nâu' => '#8B4513',
                                                                'Đen' => '#000000',
                                                                'Trắng' => '#FFFFFF',
                                                                'Xám' => '#808080',
                                                                'Kem' => '#F5F5DC',
                                                                'Vàng' => '#FFD700',
                                                                'Đỏ' => '#FF0000',
                                                                'Hồng' => '#FFC0CB',
                                                                'Xanh lá' => '#228B22',
                                                                'Xanh dương' => '#0000FF',
                                                                'Tím' => '#800080',
                                                                'Cam' => '#FFA500',
                                                                'Khác' => 'linear-gradient(45deg, #ff0000, #00ff00, #0000ff)'
                                                            ];
                                                            ?>
                                                            <?php foreach($colorList as $colorName): ?>
                                                                <span style="display:inline-block;width:18px;height:18px;border-radius:50%;margin-right:6px;vertical-align:middle;background:<?php echo isset($colorMap[$colorName]) ? $colorMap[$colorName] : '#808080'; ?>;border:1px solid #ddd;"></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <?php endif; ?>
                                                </div>
                                                
                                                    <div class="product-price">
                                                        <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                                        <?php if($product['original_price'] > $product['price']): ?>
                                                        <span class="original-price"><?php echo formatPrice($product['original_price']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                                    <div class="product-sales">Đã bán <?php echo $product['sold_count'] ?? 0; ?></div>
                                                    <button class="btn btn-primary btn-contact-center mt-2" onclick="showContactInfo()">Liên hệ ngay</button>
                                </div>
                                            </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                            <div class="pagination-section">
                                <nav aria-label="Product pagination">
                                    <ul class="pagination">
                    <?php if($page > 1): ?>
                    <li class="page-item">
                                            <a class="page-link" href="/go/products?p=<?php echo $page-1; ?>&category=<?php echo $category_filter; ?>&sale=<?php echo $sale_filter; ?>&featured=<?php echo $featured_filter; ?>&search=<?php echo urlencode($search); ?>&price_min=<?php echo $price_min; ?>&price_max=<?php echo $price_max; ?>&sort=<?php echo $sort; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="/go/products?p=<?php echo $i; ?>&category=<?php echo $category_filter; ?>&sale=<?php echo $sale_filter; ?>&featured=<?php echo $featured_filter; ?>&search=<?php echo urlencode($search); ?>&price_min=<?php echo $price_min; ?>&price_max=<?php echo $price_max; ?>&sort=<?php echo $sort; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if($page < $total_pages): ?>
                    <li class="page-item">
                                            <a class="page-link" href="/go/products?p=<?php echo $page+1; ?>&category=<?php echo $category_filter; ?>&sale=<?php echo $sale_filter; ?>&featured=<?php echo $featured_filter; ?>&search=<?php echo urlencode($search); ?>&price_min=<?php echo $price_min; ?>&price_max=<?php echo $price_max; ?>&sort=<?php echo $sort; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
                            </div>
            <?php endif; ?>
        </div>
    </div>
</div> 
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Xử lý view mode (grid/list)
    const gridView = document.getElementById('grid-view');
    const listView = document.getElementById('list-view');
    const productsContainer = document.getElementById('products-container');
    
    if (gridView && listView && productsContainer) {
        // Set default active state
        gridView.classList.add('active');
        
        gridView.addEventListener('click', function() {
            productsContainer.className = 'row';
            gridView.classList.add('active');
            listView.classList.remove('active');
        });
        
        listView.addEventListener('click', function() {
            productsContainer.className = 'row list-view';
            listView.classList.add('active');
            gridView.classList.remove('active');
        });
    }
});
function showContactInfo() {
    const modal = document.createElement('div');
    modal.className = 'contact-modal';
    modal.innerHTML = `
        <div class="contact-modal-content">
            <div class="contact-modal-header">
                <button class="close-contact-modal" onclick="closeContactModal()">&times;</button>
                <h3 style="font-family: 'Playfair Display', serif; font-weight: 400; letter-spacing: 1px;">Thông tin liên hệ</h3>
            </div>
            <div class="contact-modal-body">
                <div class="contact-info-grid">
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="contact-info-content">
                            <h4>EMCwood Store</h4>
                            <p>Công ty TNHH EMCwood<br>Chuyên cung cấp sản phẩm gỗ chất lượng cao</p>
                        </div>
                    </div>
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-info-content">
                            <h4>Địa chỉ</h4>
                            <p>123 Đường ABC, Quận XYZ<br>TP. Hồ Chí Minh, Việt Nam</p>
                        </div>
                    </div>
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contact-info-content">
                            <h4>Điện thoại & Zalo</h4>
                            <p>090-123-4567<br>Hỗ trợ 24/7</p>
                        </div>
                    </div>
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contact-info-content">
                            <h4>Giờ làm việc</h4>
                            <p>Thứ 2 - Thứ 7: 8:00 - 18:00<br>Chủ nhật: 9:00 - 16:00</p>
                        </div>
                    </div>
                </div>
                <div class="social-links">
                    <a href="https://facebook.com/emcwood" target="_blank" class="social-link-contact facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://instagram.com/emcwood" target="_blank" class="social-link-contact instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="https://zalo.me/0901234567" target="_blank" class="social-link-contact zalo">
                        <i class="fab fa-facebook-messenger"></i>
                    </a>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    modal.style.display = 'block';
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeContactModal();
        }
    });
}
function closeContactModal() {
    const modal = document.querySelector('.contact-modal');
    if (modal) {
        modal.remove();
    }
}
</script> 
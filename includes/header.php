<?php
// Đảm bảo các constants được định nghĩa
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'EMCwood');
}
if (!defined('META_DESCRIPTION')) {
    define('META_DESCRIPTION', 'Chuyên thanh lý gỗ chất lượng cao, giá tốt nhất thị trường');
}
if (!defined('META_KEYWORDS')) {
    define('META_KEYWORDS', 'thanh lý gỗ, gỗ tự nhiên, gỗ công nghiệp, nội thất gỗ');
}
?>
<!-- Header -->
<header class="header-main">
    <!-- Main Header -->
    <div class="main-header py-3">
        <div class="container">
            <div class="header-mobile-bar d-flex d-lg-none justify-content-between align-items-center" style="gap: 0.7rem; padding: 0.3rem 0;">
                <a class="navbar-brand m-0" href="/go/">
                    <span class="brand-text">EMCwood.</span>
                    <span class="brand-dot"></span>
                </a>
                <div class="d-flex align-items-center gap-3 flex-shrink-0">
                    <button onclick="showContactInfo()" class="btn btn-link text-dark p-0 text-decoration-none" style="font-size:1.5rem;">
                        <i class="fas fa-phone"></i>
                    </button>
                    <button onclick="window.location.href='/go/products'" class="btn btn-link text-dark p-0 text-decoration-none" style="font-size:1.5rem;">
                        <i class="fas fa-search"></i>
                    </button>
                    <button class="custom-hamburger" type="button" onclick="openOffcanvasMenu()">
                        <span class="hamburger-lines">
                            <span class="hamburger-line" style="width:100%"></span>
                            <span class="hamburger-line" style="width:100%"></span>
                            <span class="hamburger-line" style="width:100%"></span>
                        </span>
                    </button>
                </div>
            </div>
            <div class="row align-items-center d-none d-lg-flex">
                <!-- Logo -->
                <div class="col-lg-3 col-md-4">
                    <a class="navbar-brand" href="/go/">
                        <span class="brand-text">EMCwood.</span>
                        <span class="brand-dot"></span>
                    </a>
                </div>
                <!-- Search Bar -->
                <div class="col-lg-6 col-md-5">
                    <div class="search-container">
                        <form class="search-form" action="/go/" method="GET">
                            <input type="hidden" name="page" value="products">
                            <div class="input-group">
                                <input type="text" class="form-control search-input" 
                                       name="search" placeholder="Tìm kiếm sản phẩm..." 
                                       value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                                <button class="btn search-btn" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <!-- Contact -->
                <div class="col-lg-3 col-md-3">
                    <div class="user-actions d-flex justify-content-end align-items-center gap-3">
                        <button onclick="showContactInfo()" class="btn btn-link text-dark p-0 text-decoration-none">
                            <i class="fas fa-phone fs-5"></i>
                            <span class="ms-1">Liên hệ</span>
                        </button>
                    </div>
                </div>
            </div>
            <!-- Mobile search & contact -->
            <div class="d-lg-none" style="display:none !important;"></div>
        </div>
    </div>

    <!-- Navigation (ẩn trên mobile, chỉ hiện trên desktop) -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-top d-none d-lg-block">
        <div class="container">
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            Sản phẩm <i class="fas fa-chevron-down ms-1"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/go/products?category=1">Gỗ tự nhiên</a></li>
                            <li><a class="dropdown-item" href="/go/products?category=2">Gỗ công nghiệp</a></li>
                            <li><a class="dropdown-item" href="/go/products?category=3">Nội thất gỗ</a></li>
                            <li><a class="dropdown-item" href="/go/products?category=4">Ván gỗ</a></li>
                            <li><a class="dropdown-item" href="/go/products?category=5">Gỗ tấm</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            Khuyến mãi <i class="fas fa-chevron-down ms-1"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/go/products?sale=1">Sản phẩm giảm giá</a></li>
                            <li><a class="dropdown-item" href="/go/products?featured=1">Sản phẩm nổi bật</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/go/contact">Liên hệ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/go/store">Cửa hàng</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/go/about">Về EMCWood</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<script>
function showContactInfo() {
    // Tạo modal hiển thị thông tin liên hệ
    const modal = document.createElement('div');
    modal.className = 'contact-modal';
    modal.innerHTML = `
        <div class="contact-modal-content">
            <div class="contact-modal-header">
                <h3 style="font-family: 'Playfair Display', serif; font-weight: 400; letter-spacing: 1px;">Thông Tin Liên Hệ</h3>
                <button class="close-btn" onclick="closeContactModal()">&times;</button>
            </div>
            <div class="contact-modal-body">
                <div class="contact-info">
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="contact-info-content">
                            <h6>Công Ty TNHH EMCwood</h6>
                            <p>Chuyên cung cấp nội thất gỗ cao cấp</p>
                        </div>
                    </div>
                    
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contact-info-content">
                            <h6>Hotline</h6>
                            <a href="tel:0901234567">090-123-4567</a>
                        </div>
                    </div>
                    
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-info-content">
                            <h6>Địa chỉ</h6>
                            <p>68 Phạm Ngọc Thảo, Tây Thạnh, Tân Phú, Hồ Chí Minh</p>
                        </div>
                    </div>
                    
                    <div class="contact-info-block">
                        <div class="contact-info-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contact-info-content">
                            <h6>Giờ làm việc</h6>
                            <p>Thứ 2 - Chủ nhật: 8:00 - 20:00</p>
                        </div>
                    </div>
                    
                    <div class="social-links-contact">
                        <a href="https://facebook.com/emcwood" class="social-link-contact" title="Facebook" target="_blank">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://instagram.com/emcwood" class="social-link-contact" title="Instagram" target="_blank">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://zalo.me/0901234567" class="social-link-contact" title="Zalo" target="_blank">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="https://youtube.com/emcwood" class="social-link-contact" title="YouTube" target="_blank">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Thêm CSS cho modal
    const style = document.createElement('style');
    style.textContent = `
        .contact-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        }
        .contact-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 24px;
            max-width: 600px;
            width: 95%;
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.15);
            border: 1px solid #f0f0f0;
        }
        .contact-modal-header {
            background: linear-gradient(135deg, #ff6b35, #ff8c42);
            color: white;
            padding: 2rem 2rem 1rem 2rem;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .contact-modal-header h3 {
            margin: 0;
            color: white;
            font-size: 2rem;
            font-weight: 300;
            letter-spacing: -1px;
            font-family: 'Playfair Display', serif;
        }
        .close-btn {
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            line-height: 1;
        }
        .close-btn:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .contact-modal-body {
            background: #fff;
            padding: 2rem;
        }
        .contact-info-block {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 1.5rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 16px;
            border: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }
        .contact-info-block:hover {
            background: #f0f0f0;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .contact-info-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #ff6b35, #ff8c42);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 8px 25px rgba(255, 107, 53, 0.3);
        }
        .contact-info-content h6 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1a1a1a;
            font-family: 'Playfair Display', serif;
        }
        .contact-info-content p, .contact-info-content a {
            color: #666;
            font-size: 1rem;
            margin-bottom: 0;
            text-decoration: none;
            transition: color 0.3s ease;
            line-height: 1.5;
        }
        .contact-info-content a:hover {
            color: #ff6b35;
        }
        .social-links-contact {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #f0f0f0;
        }
        .social-link-contact {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            color: #666;
            border: 2px solid #f0f0f0;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        .social-link-contact:hover {
            background: linear-gradient(135deg, #ff6b35, #ff8c42);
            border-color: #ff6b35;
            box-shadow: 0 8px 25px rgba(255, 107, 53, 0.3);
            color: white;
        }
        @media (max-width: 768px) {
            .contact-modal-content {
            
                width: 95%;
                max-height: 90vh;
                border-radius: 16px;
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
            }
            .contact-modal-header {
                padding: 1.5rem 1.5rem 1rem 1.5rem;
            }
            .contact-modal-header h3 {
                font-size: 1.5rem;
            }
            .contact-modal-body {
                padding: 1.5rem;
            }
            .contact-info-block {
                padding: 1rem;
                gap: 1rem;
            }
            .contact-info-icon {
                width: 48px;
                height: 48px;
                font-size: 1.3rem;
            }
            .social-link-contact {
                width: 48px;
                height: 48px;
                font-size: 1.2rem;
            }
        }
    `;
    
    document.head.appendChild(style);
    document.body.appendChild(modal);
}

function closeContactModal() {
    const modal = document.querySelector('.contact-modal');
    if (modal) {
        modal.remove();
    }
}

// Offcanvas menu logic với backdrop mờ
function openOffcanvasMenu() {
    let menu = document.querySelector('.offcanvas-menu');
    let backdrop = document.querySelector('.offcanvas-backdrop');
    if (!backdrop) {
        backdrop = document.createElement('div');
        backdrop.className = 'offcanvas-backdrop';
        backdrop.onclick = closeOffcanvasMenu;
        document.body.appendChild(backdrop);
    }
    if (!menu) {
        menu = document.createElement('div');
        menu.className = 'offcanvas-menu';
        menu.innerHTML = `
            <button class="close-offcanvas" onclick="closeOffcanvasMenu()">&times;</button>
            <ul>
                <li><a class="nav-link" href="/go/products">Sản phẩm</a></li>
                <li><a class="nav-link" href="/go/products?sale=1">Khuyến mãi</a></li>
                <li><a class="nav-link" href="/go/contact">Liên hệ</a></li>
                <li><a class="nav-link" href="/go/store">Cửa hàng</a></li>
                <li><a class="nav-link" href="/go/about">Về EMCWood</a></li>
            </ul>
        `;
        document.body.appendChild(menu);
    }
    setTimeout(()=>{ menu.classList.add('open'); backdrop.style.opacity = 1; }, 10);
}
function closeOffcanvasMenu() {
    const menu = document.querySelector('.offcanvas-menu');
    const backdrop = document.querySelector('.offcanvas-backdrop');
    if (menu) menu.classList.remove('open');
    if (backdrop) backdrop.style.opacity = 0;
    setTimeout(()=>{ if(menu) menu.remove(); if(backdrop) backdrop.remove(); }, 350);
}
</script>

<style>
@media (max-width: 991px) {
    .header-top-mobile, .search-container, .user-actions {
        display: none !important;
    }
    .header-mobile-bar {
        width: 100%;
        padding: 0.3rem 0.2rem;
        background: #fff;
    }
    .navbar-brand {
        font-size: 0.95rem;
        padding: 0;
        margin-right: 0;
    }
    .search-form {
        width: 100%;
        max-width: 350px;
    }
    .search-input {
        font-size: 0.9rem;
        padding: 7px 8px;
    }
    .user-actions {
        justify-content: center !important;
        margin-top: 0;
    }
    .user-actions span {
        font-size: 0.9rem;
    }
    .navbar-toggler {
        font-size: 1.7rem;
        margin-left: 0.3rem;
    }
    .main-header .row.align-items-center > div {
        width: 100%;
        margin-bottom: 0;
    }
    .navbar {
        border-top: none;
    }
    .navbar-collapse {
        display: none !important;
    }
    .offcanvas-backdrop {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0,0,0,0.4);
        z-index: 99998;
        transition: opacity 0.3s;
        opacity: 1;
    }
    .offcanvas-menu {
        position: fixed;
        top: 0;
        right: 0;
        width: 85vw;
        max-width: 340px;
        height: 100vh;
        background: #fff;
        z-index: 99999;
        box-shadow: -2px 0 16px rgba(0,0,0,0.08);
        transform: translateX(100%);
        transition: transform 0.3s cubic-bezier(.4,0,.2,1);
        padding: 2rem 1.2rem 1.2rem 1.2rem;
        overflow-y: auto;
    }
    .offcanvas-menu.open {
        transform: translateX(0);
    }
    .offcanvas-menu .close-offcanvas {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: none;
        border: none;
        font-size: 2rem;
        color: #ff6b35;
        cursor: pointer;
    }
    .offcanvas-menu ul {
        list-style: none;
        padding: 0;
        margin: 2rem 0 0 0;
    }
    .offcanvas-menu .nav-link, .offcanvas-menu .dropdown-item {
        display: block;
        padding: 1.1rem 0;
        font-size: 1.15rem;
        color: #222;
        border-bottom: 1px solid #f0f0f0;
        text-decoration: none;
        font-weight: 500;
        text-align: left;
    }
    .offcanvas-menu .dropdown-menu {
        display: block;
        background: none;
        border: none;
        box-shadow: none;
        padding-left: 1rem;
    }
    .offcanvas-menu .dropdown-toggle:after {
        display: none;
    }
    .custom-hamburger {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: none;
        border: none;
        padding: 0;
        cursor: pointer;
        position: relative;
        z-index: 10001;
    }
    .hamburger-lines {
        width: 26px;
        height: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .hamburger-line {
        height: 4px;
        border-radius: 2px;
        background: #222;
        transition: background 0.2s;
    }
    .custom-hamburger:hover .hamburger-line {
        background: #ff6b35;
    }
}
@media (max-width: 576px) {
    .navbar-brand {
        font-size: 0.85rem;
    }
    .search-input {
        font-size: 0.85rem;
        padding: 6px 6px;
    }
    .offcanvas-menu {
        width: 98vw;
        padding: 1.2rem 0.5rem 0.5rem 0.5rem;
    }
}
@media (max-width: 768px) {
    .contact-modal-content {
        width: 95vw;
        max-width: 340px;
        height: auto;
        border-radius: 12px;
        padding: 0 !important;
        overflow: visible !important; /* Đảm bảo không bị cắt */
    }
    .contact-modal-header {
        padding: 1rem 1rem 0.7rem 1rem !important;
    }
    .contact-modal-header h3 {
        font-size: 1.1rem !important;
    }
    .contact-modal-body {
        border-radius:20px;
        padding: 1rem !important;
        overflow: visible !important;
        max-height: none !important;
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
    .social-links-contact {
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
.contact-modal-content {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    padding: 0 !important;
}
.contact-modal-header {
    background: linear-gradient(135deg, #ff6b35, #ff8c42);
    color: white;
    padding: 1rem 0 0.7rem 0 !important;
    margin: 0;
    width: 100%; /* Đảm bảo phủ kín */
}
.contact-modal-header h3 {
    margin: 0;
    font-size: 1.1rem !important;
}
.contact-modal-body {
    background: #fff;
    padding: 1rem !important;
}
</style>


<?php
// sidebar.php

// **************************************************************************
// 1. PHP LOGIC - Check Active Page
// **************************************************************************
$active_page = basename($_SERVER['PHP_SELF']);

function is_active($page, $active_page)
{
    return (basename($page) === basename($active_page)) ? 'active' : '';
}

function is_active_parent($pages, $active_page)
{
    foreach ($pages as $page) {
        if (basename($page) === basename($active_page)) {
            return 'active-parent';
        }
    }
    return '';
}

$project_pages = ['pm_project.php', 'service_project.php'];
$is_project_active = is_active_parent($project_pages, $active_page);
?>

<style>
    /* **************************************************************************
       2. CSS STYLES - ปรับปรุงใหม่ให้เป็น Fixed Sidebar และ Responsive
       ************************************************************************** */
    @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;700&display=swap');

    :root {
        --primary-color: #5599ff;
        --primary-dark: #3a75c4;
        --sidebar-width: 250px;
        --sidebar-collapsed-width: 70px;
        --sidebar-bg: #ffffff;
        --sidebar-color: #555;
        --highlight-color: #e9f0ff;
        --active-color: var(--primary-color);
        --text-white: #ffffff;
        --danger-color: #e74c3c;
    }

    body {
        font-family: 'Sarabun', sans-serif;
        margin: 0;
        background-color: #f5f5f5;
    }

    /* Sidebar Layout - Fixed Position */
    .sidebar {
        width: var(--sidebar-width);
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        background-color: var(--sidebar-bg);
        color: var(--sidebar-color);
        z-index: 1000;
        transition: transform 0.3s ease, width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        overflow-x: hidden;
        overflow-y: auto;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        padding: 20px 0;
        flex-shrink: 0;
    }

    /* Scrollbar Styling */
    .sidebar::-webkit-scrollbar { width: 5px; }
    .sidebar::-webkit-scrollbar-thumb { background: #ccd6e0; border-radius: 10px; }
    .sidebar::-webkit-scrollbar-track { background: transparent; }

    /* Toggle State (Desktop) */
    .sidebar.collapsed {
        width: var(--sidebar-collapsed-width);
    }

    /* Header */
    .sidebar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 15px 15px 15px;
        min-height: 50px;
    }

    .sidebar-logo {
        max-height: 45px;
        width: auto;
        object-fit: contain;
        display: block;
    }

    .sidebar h2 { display: none; }

    .sidebar-toggle-btn {
        background: transparent;
        border: 1px solid #ddd;
        color: #555;
        width: 35px;
        height: 35px;
        border-radius: 8px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        margin-left: 10px;
    }
    .sidebar-toggle-btn:hover { background: #f0f0f0; color: var(--primary-dark); }

    /* Menu Items */
    .sidebar-nav {
        list-style: none;
        padding: 0 15px;
        margin: 10px 0;
        flex-grow: 1;
    }

    .sidebar-nav li a {
        display: flex;
        align-items: center;
        padding: 10px 15px;
        color: var(--sidebar-color);
        text-decoration: none;
        font-size: 1rem;
        transition: all 0.2s;
        border-radius: 8px;
        white-space: nowrap;
    }

    .sidebar-nav li a:hover {
        background-color: var(--highlight-color);
        color: var(--primary-dark);
    }

    .sidebar-nav li.active a,
    .sidebar-nav li.active-parent>a {
        background: var(--primary-color);
        color: var(--text-white);
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(85, 153, 255, 0.3);
    }

    .sidebar-nav i {
        min-width: 30px;
        font-size: 1.1rem;
        text-align: center;
        margin-right: 10px;
    }

    .sidebar-nav li.active a i,
    .sidebar-nav li.active-parent>a i { color: var(--text-white); }
    .sidebar-nav li a:not(.active):not(.active-parent) i { color: var(--primary-dark); }

    /* Submenu */
    .submenu {
        list-style: none;
        padding: 0;
        background-color: transparent;
        display: none;
    }
    .submenu li a { padding-left: 60px; font-size: 0.95rem; color: #777; }
    .submenu li a:hover { background-color: #f0f0f0; color: var(--primary-dark); }
    .submenu li.active a { background: #f0f0f0; color: var(--primary-dark); font-weight: 600; }

    /* Footer */
    .sidebar-footer {
        padding: 15px 15px 5px 15px;
        border-top: 1px solid #eee;
        background: transparent;
    }
    .sidebar-footer a {
        display: flex;
        align-items: center;
        color: var(--danger-color);
        text-decoration: none;
        padding: 10px;
        border-radius: 8px;
        transition: 0.2s;
    }
    .sidebar-footer a:hover { background: #ffebeb; }

    /* User Status */
    .sidebar-user-status {
        padding: 10px 15px 20px 15px;
        background: transparent;
        color: #999;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        cursor: default;
    }
    .sidebar-user-status i {
        min-width: 30px;
        text-align: center;
        margin-right: 10px;
        color: var(--primary-dark);
        padding-left: 0;
    }

    /* Collapsed Adjustments */
    .sidebar.collapsed .sidebar-nav { padding: 0; }
    .sidebar.collapsed .sidebar-nav li a { padding: 15px 0; justify-content: center; border-radius: 0; }
    .sidebar.collapsed .sidebar-nav i { margin-right: 0; font-size: 1.3rem; }
    .sidebar.collapsed .link-text,
    .sidebar.collapsed .fa-caret-down,
    .sidebar.collapsed .sidebar-footer div,
    .sidebar.collapsed .sidebar-logo,
    .sidebar.collapsed .sidebar-user-status span { display: none; }
    .sidebar.collapsed .submenu { display: none !important; }
    .sidebar.collapsed .sidebar-user-status { justify-content: center; padding: 15px 0; }
    .sidebar.collapsed .sidebar-user-status i { margin-right: 0; padding-left: 0; }
    .sidebar.collapsed .sidebar-footer { padding: 15px 0 5px 0; }
    .sidebar.collapsed .sidebar-footer a { justify-content: center; padding: 10px 0; }
    .sidebar.collapsed .sidebar-footer a span { display: none; }
    .sidebar.collapsed .sidebar-footer a i { margin-right: 0; }
    .sidebar.collapsed .sidebar-header { justify-content: center; padding: 15px 0; }

    /* Modal Styles */
    .modal-overlay {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(3px);
        display: none; justify-content: center; align-items: center;
        z-index: 2000; opacity: 0; transition: opacity 0.3s;
    }
    .modal-overlay.active { display: flex; opacity: 1; }
    .modal-content {
        background: white; padding: 30px; border-radius: 12px;
        width: 90%; max-width: 380px; text-align: center;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2); transform: scale(0.9);
        transition: 0.3s; font-family: 'Sarabun', sans-serif;
    }
    .modal-overlay.active .modal-content { transform: scale(1); }
    .modal-icon { font-size: 3rem; color: #f39c12; margin-bottom: 15px; }
    .modal-actions { margin-top: 25px; display: flex; justify-content: center; gap: 10px; }
    .modal-btn { padding: 10px 25px; border: none; border-radius: 6px; cursor: pointer; font-family: inherit; font-size: 0.95rem; }
    .cancel-btn { background: #edf2f7; color: #4a5568; }
    .logout-btn { background: var(--danger-color); color: white; }

    /* =========================================
       RESPONSIVE & MOBILE STYLES (NEW)
       ========================================= */
    
    /* ปุ่มเปิดเมนูสำหรับมือถือ (เริ่มต้นซ่อนไว้) */
    .mobile-menu-btn {
        display: none;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1100;
        background: var(--primary-color);
        color: white;
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        cursor: pointer;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    /* ฉากหลังสีดำสำหรับมือถือ */
    #mobile-overlay-backdrop {
        display: none;
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 999;
        backdrop-filter: blur(2px);
    }
    #mobile-overlay-backdrop.active { display: block; }

    /* เมื่อหน้าจอเล็กกว่า 768px (Mobile/Tablet Portrait) */
    @media (max-width: 768px) {
        .mobile-menu-btn {
            display: flex; /* แสดงปุ่มเมนู */
        }

        .sidebar {
            transform: translateX(-100%); /* ซ่อน Sidebar ไปทางซ้าย */
            width: 250px !important; /* บังคับความกว้างเต็มเมื่อเปิด */
            box-shadow: none;
        }

        /* คลาสสำหรับเปิด Sidebar ในมือถือ */
        .sidebar.mobile-active {
            transform: translateX(0);
            box-shadow: 5px 0 15px rgba(0,0,0,0.1);
        }

        /* ซ่อนปุ่มย่อ/ขยายเดิมใน Sidebar เมื่ออยู่ในมือถือ */
        .sidebar-toggle-btn {
            display: none;
        }

        /* ปรับ Header Sidebar ในมือถือ */
        .sidebar-header {
            justify-content: center; /* จัดโลโก้กลาง */
        }
    }
</style>

<button id="mobile-menu-btn" class="mobile-menu-btn">
    <i class="fas fa-bars"></i>
</button>

<div id="mobile-overlay-backdrop"></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="images/Logo G.png" alt="GMesh Logo" class="sidebar-logo">
        
        <button class="sidebar-toggle-btn" id="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <ul class="sidebar-nav">
        <li class="<?php echo is_active('dashboard.php', $active_page); ?>">
            <a href="dashboard.php" title="Dashboard">
                <i class="fas fa-tachometer-alt"></i> <span class="link-text">Dashboard</span>
            </a>
        </li>

        <li class="<?php echo is_active('customers.php', $active_page); ?>">
            <a href="customers.php" title="ข้อมูลลูกค้า">
                <i class="fas fa-users"></i> <span class="link-text">ข้อมูลลูกค้า</span>
            </a>
        </li>

        <li class="has-submenu <?php echo $is_project_active; ?>">
            <a href="#" class="toggle-btn" title="Project">
                <i class="fas fa-boxes"></i>
                <span class="link-text">Project</span>
                <i class="fas fa-caret-down ms-auto" style="margin-left: auto; min-width: auto; font-size: 0.8rem;"></i>
            </a>
            <ul class="submenu">
                <li class="<?php echo is_active('pm_project.php', $active_page); ?>">
                    <a href="pm_project.php"><i class="fas fa-circle" style="font-size: 6px;"></i> PM Project</a>
                </li>
                <li class="<?php echo is_active('service_project.php', $active_page); ?>">
                    <a href="service_project.php"><i class="fas fa-circle" style="font-size: 6px;"></i> Service Project</a>
                </li>
            </ul>
        </li>

        <li class="<?php echo is_active('product.php', $active_page); ?>">
            <a href="product.php" title="Product">
                <i class="fas fa-cogs"></i> <span class="link-text">Product</span>
            </a>
        </li>

        <li class="<?php echo is_active('manage_admin.php', $active_page); ?>">
            <a href="manage_admin.php" title="Edit user">
                <i class="fas fa-calendar-alt"></i> <span class="link-text">แก้ไขผู้ใช้งาน</span>
            </a>
        </li>

        <li class="<?php echo is_active('index.php', $active_page); ?>">
            <a href="index.php" title="เเจ้งเตือน">
                <i class="fas fa-bell"></i> <span class="link-text">เเจ้งเตือน</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <a href="#" id="logout-btn">
            <i class="fas fa-sign-out-alt"></i> <span class="link-text">‎ออกจากระบบ</span>
        </a>
    </div>

    <div class="sidebar-user-status">
        <i class="fas fa-user-shield"></i>
        <span class="link-text">สถานะ:
            <?php echo isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'แอดมิน'; ?></span>
    </div>
</div>

<div id="custom-logout-modal" class="modal-overlay">
    <div class="modal-content">
        <i class="fas fa-exclamation-triangle modal-icon"></i>
        <h2>ยืนยันการออกจากระบบ</h2>
        <p>คุณต้องการออกจากระบบใช่หรือไม่?</p>
        <div class="modal-actions">
            <button id="modal-cancel-btn" class="modal-btn cancel-btn">ยกเลิก</button>
            <button id="modal-logout-btn" class="modal-btn logout-btn">ยืนยัน</button>
        </div>
    </div>
</div>

<script>
    if (typeof jQuery == 'undefined') {
        console.error("jQuery is required.");
    } else {
        $(document).ready(function () {

            // ฟังก์ชันปรับ Margin เนื้อหาหลัก (Responsive)
            function adjustContent(isCollapsed) {
                // ถ้าเป็นมือถือ ไม่ต้องดันเนื้อหา (เพราะ Sidebar จะเป็น Overlay)
                if ($(window).width() <= 768) {
                    $('.main-content').css('margin-left', '0px');
                    return;
                }
                
                // ถ้าเป็น Desktop
                const width = isCollapsed ? '70px' : '250px';
                $('.main-content').css({
                    'margin-left': width,
                    'transition': 'margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
                });
            }

            // เรียกใช้ครั้งแรก
            adjustContent($('#sidebar').hasClass('collapsed'));

            // Mobile Toggle Logic
            $('#mobile-menu-btn').click(function() {
                $('#sidebar').addClass('mobile-active');
                $('#mobile-overlay-backdrop').addClass('active');
            });

            // ปิดเมื่อกดที่พื้นหลัง (Backdrop)
            $('#mobile-overlay-backdrop').click(function() {
                $('#sidebar').removeClass('mobile-active');
                $('#mobile-overlay-backdrop').removeClass('active');
            });

            // Desktop Toggle Logic
            $('#sidebar-toggle').click(function () {
                const sidebar = $('.sidebar');
                sidebar.toggleClass('collapsed');

                const isCollapsed = sidebar.hasClass('collapsed');
                adjustContent(isCollapsed);

                if (isCollapsed) {
                    $(this).find('i').removeClass('fa-bars').addClass('fa-chevron-right');
                } else {
                    $(this).find('i').removeClass('fa-chevron-right').addClass('fa-bars');
                }
            });

            // ตรวจสอบเมื่อมีการปรับขนาดหน้าจอ
            $(window).resize(function() {
                // ถ้าขยายจอเป็น Desktop ให้ลบสถานะ Mobile ทิ้ง
                if ($(window).width() > 768) {
                    $('#sidebar').removeClass('mobile-active');
                    $('#mobile-overlay-backdrop').removeClass('active');
                }
                adjustContent($('#sidebar').hasClass('collapsed'));
            });

            // Submenu Logic
            $('.has-submenu > .toggle-btn').click(function (e) {
                e.preventDefault();
                // ถ้า Sidebar ย่ออยู่ (ใน Desktop) ห้ามเปิด Submenu
                if ($('.sidebar').hasClass('collapsed') && $(window).width() > 768) return;

                const parent = $(this).parent();
                const submenu = $(this).next('.submenu');

                $('.has-submenu').not(parent).find('.submenu').slideUp(250);
                $('.has-submenu').not(parent).removeClass('active-parent').find('.fa-caret-down').css('transform', 'rotate(0deg)');

                submenu.slideToggle(250);
                parent.toggleClass('active-parent');

                const icon = $(this).find('.fa-caret-down');
                if (parent.hasClass('active-parent')) {
                    icon.css('transform', 'rotate(180deg)');
                } else {
                    icon.css('transform', 'rotate(0deg)');
                }
            });

            if ($('.has-submenu').hasClass('active-parent')) {
                $('.has-submenu .submenu').show();
                $('.has-submenu .fa-caret-down').css('transform', 'rotate(180deg)');
            }

            // Logout Modal Logic
            $('#logout-btn').click(function (e) {
                e.preventDefault();
                $('#custom-logout-modal').addClass('active');
            });

            $('#modal-cancel-btn').click(function () {
                $('#custom-logout-modal').removeClass('active');
            });

            $('#modal-logout-btn').click(function () {
                window.location.href = 'logout.php';
            });

            $('#custom-logout-modal').click(function (e) {
                if ($(e.target).is(this)) {
                    $(this).removeClass('active');
                }
            });
        });
    }
</script>
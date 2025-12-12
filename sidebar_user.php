<?php
include_once 'auth.php'; 
$current_page = basename($_SERVER['PHP_SELF']);

// --- Logic นับจำนวนแจ้งเตือนวันนี้ (เหมือนเดิม) ---
$alert_count = 0;
$alert_file = 'reminders.json';

if (file_exists($alert_file)) {
    $json_content = file_get_contents($alert_file);
    $alert_data = json_decode($json_content, true);
    
    if (is_array($alert_data)) {
        $today_str = date('Y-m-d');
        foreach ($alert_data as $alert) {
            if (isset($alert['reminder_date']) && $alert['reminder_date'] == $today_str) {
                $alert_count++;
            }
        }
    }
}
?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="images/Logo.png" alt="Logo" style="max-height: 40px;"> 
        
        <i class="fas fa-times close-icon" id="closeSidebarBtn" style="cursor: pointer;"></i>
    </div>
    
    <ul class="nav-menu">
        <li class="<?= $current_page == 'user_dashboard.php' ? 'active' : '' ?>">
            <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        </li>
        
        <li class="<?= $current_page == 'customers_user.php' ? 'active' : '' ?>">
            <a href="customers_user.php"><i class="fas fa-users"></i> ข้อมูลลูกค้า</a>
        </li>
        
        <li class="dropdown <?= ($current_page == 'pmproject_user.php' || $current_page == 'service_user.php') ? 'active' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleProject()">
                <div style="display:flex; align-items:center; flex:1;">
                    <i class="fas fa-cubes"></i> Project
                </div>
                <i class="fas fa-caret-down caret-icon"></i>
            </a>
            <ul class="submenu <?= ($current_page == 'pmproject_user.php' || $current_page == 'service_user.php') ? 'show' : '' ?>" id="projectSubmenu">
                <li class="<?= $current_page == 'pmproject_user.php' ? 'sub-active' : '' ?>">
                    <a href="pmproject_user.php">- PM Project</a>
                </li>
                <li class="<?= $current_page == 'service_user.php' ? 'sub-active' : '' ?>">
                    <a href="service_user.php">- Service Project</a>
                </li>
            </ul>
        </li>
        
        <li class="<?= $current_page == 'product_user.php' ? 'active' : '' ?>">
            <a href="product_user.php"><i class="fas fa-microchip"></i> Product</a>
        </li>

        <li class="<?= $current_page == 'index_user.php' ? 'active' : '' ?>">
            <a href="index_user.php" style="display: flex; justify-content: space-between; align-items: center;">
                <span><i class="fas fa-bell"></i> แจ้งเตือน</span>
                <?php if($alert_count > 0): ?>
                    <span style="background: #dc3545; color: white; padding: 2px 8px; border-radius: 20px; font-size: 0.8rem; margin-right: 10px;">
                        <?= $alert_count ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt" style="margin-right:10px;"></i> ออกจากระบบ</a>
        <div class="status-bar"><i class="fas fa-user"></i> สถานะ: ผู้ใช้งาน</div>
    </div>
</div>
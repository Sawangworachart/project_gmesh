<?php
session_start();
include_once 'auth.php'; 

// โหลดข้อมูลแจ้งเตือน (เชื่อมข้อมูลกับ Admin)
$file = 'reminders.json';
$reminders = array(); 
if (file_exists($file)) {
    $reminders = json_decode(file_get_contents($file), true);
    if (!is_array($reminders)) $reminders = array();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>User: รายการแจ้งเตือน</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style_user.css"> 
    
    <style>
        .bg-today { background-color: #fffbf0 !important; }
    </style>
</head>
<body>
    
    <?php include 'sidebar_user.php'; ?>

    <div class="main-content">
        <h1 class="page-title"><i class="fas fa-bell" style="color:var(--blue-header)"></i> รายการแจ้งเตือน</h1>
        
        <div class="content-card">
            <div class="d-flex justify-content-end mb-3" style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                <span class="text-muted"><i class="far fa-calendar-alt me-2"></i> <?php echo date('d M Y'); ?></span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th width="70%" class="ps-4 py-3">หัวข้อกิจกรรม</th>
                            <th width="30%" class="py-3 text-center">วันที่แจ้งเตือน</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reminders)): ?>
                            <tr>
                                <td colspan="2" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-clipboard fa-3x mb-3 opacity-25"></i>
                                    <p>ยังไม่มีรายการแจ้งเตือน</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            // เรียงวันที่
                            usort($reminders, function($a, $b) {
                                $da = $a['reminder_date'] ? $a['reminder_date'] : '9999-99-99';
                                $db = $b['reminder_date'] ? $b['reminder_date'] : '9999-99-99';
                                return strcmp($da, $db);
                            });
                            
                            foreach ($reminders as $item): 
                                $display_date = "ไม่กำหนด";
                                $badge_class = "bg-secondary bg-opacity-10 text-secondary";
                                $row_style = ""; 
                                $icon_date = "fa-calendar";
                                $title_color = "text-dark";
                                $icon_color = "text-primary";
                                $is_today = false;

                                if (!empty($item['reminder_date'])) {
                                    $ts = strtotime($item['reminder_date']);
                                    $display_date = date('d/m/Y', $ts);
                                    
                                    if (date('Y-m-d') == $item['reminder_date']) {
                                        // วันนี้
                                        $badge_class = "bg-warning text-dark shadow-sm"; 
                                        $display_date = "วันนี้";
                                        $icon_date = "fa-bell";
                                        $row_style = "background-color: #fffbf0;";
                                        $icon_color = "text-warning";
                                        $is_today = true;
                                    } elseif ($item['reminder_date'] < date('Y-m-d')) {
                                        // ผ่านมาแล้ว
                                        $badge_class = "bg-secondary text-white";
                                        $icon_date = "fa-check";
                                        $title_color = "text-muted";
                                        $icon_color = "text-muted";
                                    } else {
                                        // อนาคต
                                        $badge_class = "bg-primary text-white";
                                    }
                                }
                            ?>
                            <tr style="<?php echo $row_style; ?>">
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-start">
                                        <div class="me-3 mt-1 <?php echo $icon_color; ?>">
                                            <i class="fa-solid fa-circle-info"></i>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold <?php echo $title_color; ?> mb-1 fs-6"><?php echo htmlspecialchars($item['title']); ?></h5>
                                            <?php if(!empty($item['details'])): ?>
                                                <p class="text-muted mb-0 small text-truncate" style="max-width: 500px;">
                                                    <?php echo htmlspecialchars($item['details']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill <?php echo $badge_class; ?> px-3 py-2 fw-normal">
                                        <i class="fa-solid <?php echo $icon_date; ?> me-1"></i> <?php echo $display_date; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header bg-primary text-white">
                <i class="fa-solid fa-bell me-2"></i>
                <strong class="me-auto">แจ้งเตือนวันนี้!</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body bg-white" id="toastMessage"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="js/main_user.js"></script>

    <script>
        // Script ตรวจสอบวันที่และเด้งแจ้งเตือน
        window.addEventListener('load', function() {
            const reminders = <?php echo json_encode($reminders); ?>;
            const today = new Date().toISOString().split('T')[0];
            
            reminders.forEach(item => {
                if (item.reminder_date === today) {
                    if(!sessionStorage.getItem('notified_' + item.title)) {
                        document.getElementById('toastMessage').innerText = "ถึงกำหนดกิจกรรม: " + item.title;
                        const toast = new bootstrap.Toast(document.getElementById('liveToast'));
                        toast.show();
                        sessionStorage.setItem('notified_' + item.title, true);
                    }
                }
            });
        });
    </script>
</body>
</html>
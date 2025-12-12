<?php
// pmproject_user.php
session_start();
include_once 'auth.php'; 
require_once 'db.php';

// --- ดึงข้อมูลจาก Database (เหมือนของ Admin) ---
$projects = [];
$sql = "SELECT p.*, c.customers_name 
        FROM pm_project p 
        LEFT JOIN customers c ON p.customers_id = c.customers_id 
        ORDER BY p.pmproject_id DESC";
$result = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($result)) {
    $projects[] = [
        'id' => $row['pmproject_id'],
        'project_no' => $row['number'],          // เลขที่โครงการ
        'name' => $row['project_name'],          // ชื่อโครงการ
        'customer' => $row['customers_name'],    // ลูกค้า
        'responsible' => $row['responsible_person'], // ผู้รับผิดชอบ
        'status' => $row['status'],              // สถานะ
        'contract_period' => $row['contract_period'], // ระยะเวลาสัญญา
        'ma_detail' => $row['going_ma'],         // รายละเอียด MA
        'start_date' => $row['deliver_work_date'], // วันส่งมอบ (เริ่ม)
        'end_date' => $row['end_date']           // วันสิ้นสุด
    ];
}

// Stats Logic (คำนวณสถิติเบื้องต้น)
$stats = ['total' => count($projects), 'pending' => 0, 'doing' => 0, 'done' => 0, 'overdue' => 0];
foreach ($projects as $p) {
    if ($p['status'] == 'In Progress') $stats['doing']++;
    elseif ($p['status'] == 'Completed') $stats['done']++;
    elseif ($p['status'] == 'Pending') $stats['pending']++;
    
    // เช็ค Overdue (ถ้ายังไม่เสร็จ และเลยกำหนดส่ง)
    $endDateObj = DateTime::createFromFormat('Y-m-d', $p['end_date']);
    if ($p['status'] != 'Completed' && $endDateObj && $endDateObj < new DateTime()) {
        $stats['overdue']++;
    }
}

// ฟังก์ชันแปลงวันที่เป็น format ไทย (ถ้าต้องการ) หรือแสดงตาม DB
function formatDate($date) {
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function getStatusBadgeClass($status) {
    switch ($status) {
        case 'In Progress': return 'bg-info'; 
        case 'Completed': return 'bg-success'; 
        default: return 'bg-secondary'; 
    }
}

function getStatusText($status) {
    switch ($status) {
        case 'In Progress': return 'กำลังดำเนินการ'; 
        case 'Completed': return 'เสร็จสมบูรณ์'; 
        case 'Pending': return 'รอดำเนินการ';
        default: return $status; 
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>User: Project Management</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style_user.css">

    <style>
        .stat-card {
            background: #fff; padding: 20px; border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 5px solid #ccc; height: 100%;
        }
        .stat-card h4 { font-size: 0.9rem; color: #6b7280; margin-bottom: 5px; }
        .stat-card .value { font-size: 2rem; font-weight: bold; color: #333; margin: 0; }
        .border-blue { border-left-color: #3b82f6; }
        .border-yellow { border-left-color: #fbbf24; }
        .border-cyan { border-left-color: #06b6d4; }
        .border-red { border-left-color: #ef4444; }
        
        .project-title { font-weight: 600; color: #3b82f6; display: block; margin-bottom: 2px; text-decoration: none; }
        .project-no { font-size: 0.85rem; color: #64748b; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; display: inline-block;}
        
        /* ปรับแต่งตารางให้รองรับข้อมูลเยอะ */
        .table td { vertical-align: top !important; font-size: 0.9rem; }
        .ma-detail { font-size: 0.85rem; color: #475569; max-width: 250px; white-space: normal; line-height: 1.4; }
        .date-col { font-size: 0.85rem; white-space: nowrap; }
    </style>
</head>
<body>

    <?php include 'sidebar_user.php'; ?>

    <div class="main-content">
        <h4 class="page-title"><i class="fas fa-list-ul"></i> Project Management</h4>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card border-blue">
                    <h4>ทั้งหมด</h4>
                    <p class="value"><?= $stats['total'] ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-yellow">
                    <h4>รอดำเนินการ</h4>
                    <p class="value"><?= $stats['pending'] ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-cyan">
                    <h4>กำลังทำ/เสร็จ</h4>
                    <p class="value"><?= $stats['doing'] + $stats['done'] ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-red">
                    <h4>เกินกำหนด</h4>
                    <p class="value"><?= $stats['overdue'] ?></p>
                </div>
            </div>
        </div>

        <div class="table-card">
            <div class="d-flex justify-content-end mb-3">
                <div class="search-wrapper" style="margin-left:auto;">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="ค้นหารหัส, ชื่อโปรเจ็ค..." onkeyup="searchTable('projectTable', 'searchInput')">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle" id="projectTable">
                    <thead>
                        <tr>
                            <th width="20%">ชื่อโครงการ / เลขที่</th>
                            <th width="15%">ลูกค้า</th>
                            <th width="10%">ผู้รับผิดชอบ</th>
                            <th width="10%">สถานะ</th>
                            <th width="8%">สัญญา</th>
                            <th width="22%">รายละเอียด MA</th>
                            <th width="10%">ส่งมอบ/สิ้นสุด</th>
                            <th width="5%" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($projects)): ?>
                            <tr><td colspan="8" class="text-center text-muted p-4">ไม่พบข้อมูลโครงการ</td></tr>
                        <?php else: ?>
                            <?php foreach ($projects as $row): ?>
                            <tr>
                                <td>
                                    <span class="project-title"><?= htmlspecialchars($row['name']) ?></span>
                                    <span class="project-no"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($row['project_no']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($row['customer']) ?></td>
                                <td>
                                    <?php if($row['responsible'] != '-' && $row['responsible'] != ''): ?>
                                        <div style="display:flex; align-items:center; gap:5px;">
                                            <i class="fas fa-user-circle text-muted"></i> 
                                            <?= htmlspecialchars($row['responsible']) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= getStatusBadgeClass($row['status']) ?>">
                                        <?= getStatusText($row['status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($row['contract_period']) ?></td>
                                <td>
                                    <div class="ma-detail">
                                        <?= nl2br(htmlspecialchars($row['ma_detail'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="date-col">
                                        <div title="วันส่งมอบ"><i class="fas fa-truck text-primary"></i> <?= formatDate($row['start_date']) ?></div>
                                        <div title="วันสิ้นสุดสัญญา" style="margin-top:4px;"><i class="fas fa-flag-checkered text-danger"></i> <?= formatDate($row['end_date']) ?></div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <button class="btn-view" title="ดูรายละเอียด"><i class="fas fa-eye"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script src="js/main_user.js"></script>
</body>
</html>
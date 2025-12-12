<?php
// user_dashboard.php
session_start();
include_once 'auth.php'; 
require_once 'db.php'; // เชื่อมต่อฐานข้อมูล

// --- 1. Stats Data (ดึงจำนวนจริง) ---
// โครงการ PM ทั้งหมด
$sql_pm = "SELECT COUNT(*) as total FROM pm_project";
$res_pm = mysqli_query($conn, $sql_pm);
$pm_total = mysqli_fetch_assoc($res_pm)['total'];

// งานซ่อมที่รอดำเนินการ (สมมติว่าถ้ายังไม่มี end_date คือรอดำเนินการ)
$sql_srv = "SELECT COUNT(*) as total FROM service_project WHERE end_date IS NULL";
$res_srv = mysqli_query($conn, $sql_srv);
$service_pending = mysqli_fetch_assoc($res_srv)['total'];

// อุปกรณ์ในระบบ
$sql_prod = "SELECT COUNT(*) as total FROM product";
$res_prod = mysqli_query($conn, $sql_prod);
$device_total = mysqli_fetch_assoc($res_prod)['total'];

// ลูกค้าทั้งหมด
$sql_cust = "SELECT COUNT(*) as total FROM customers";
$res_cust = mysqli_query($conn, $sql_cust);
$customer_total = mysqli_fetch_assoc($res_cust)['total'];

$stats = [
    'pm_total' => $pm_total,
    'service_pending' => $service_pending,
    'device_total' => $device_total,
    'customer_total' => $customer_total
];

// --- 2. Chart Data (PM Status) ---
// นับจำนวนตามสถานะจากตาราง pm_project
$sql_chart = "SELECT status, COUNT(*) as count FROM pm_project GROUP BY status";
$res_chart = mysqli_query($conn, $sql_chart);

$status_counts = ['In Progress' => 0, 'Completed' => 0, 'Pending' => 0];
while($row = mysqli_fetch_assoc($res_chart)) {
    // ปรับ key ให้ตรงกับ case ในฐานข้อมูล (ถ้าฐานข้อมูลเก็บเป็นภาษาไทยอาจต้อง map ค่าใหม่)
    if (stripos($row['status'], 'Progress') !== false) $status_counts['In Progress'] += $row['count'];
    elseif (stripos($row['status'], 'Completed') !== false || stripos($row['status'], 'เสร็จ') !== false) $status_counts['Completed'] += $row['count'];
    else $status_counts['Pending'] += $row['count'];
}
// เรียงลำดับข้อมูลให้ตรงกับ labels ใน Chart: ['In Progress', 'Completed', 'Pending']
$chart_data = [$status_counts['In Progress'], $status_counts['Completed'], $status_counts['Pending']];

// --- 3. Table Data (Recent Service Requests - ล่าสุด 5 รายการ) ---
$recent_services = [];
$sql_recent = "SELECT s.*, c.customers_name 
               FROM service_project s 
               JOIN customers c ON s.customers_id = c.customers_id 
               ORDER BY s.created_at DESC LIMIT 5";
$res_recent = mysqli_query($conn, $sql_recent);
while($row = mysqli_fetch_assoc($res_recent)) {
    $recent_services[] = [
        'date' => date('d/m/Y', strtotime($row['start_date'])),
        'customer' => $row['customers_name'],
        'subject' => $row['project_name'] . '<br><small class="text-muted">'. $row['equipment'] .'</small>',
        'status' => $row['status'],
        'responsible' => 'Admin' // ใน DB ยังไม่มีฟิลด์ responsible สำหรับ service, ใช้ค่า default หรือเพิ่มใน DB ภายหลัง
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Overview</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style_user.css">
    <link rel="stylesheet" href="css/dashboard_user.css"> <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* CSS เพิ่มเติมจาก dashboard_user.php เดิม */
        .dash-card {
            background: #fff; border-radius: 8px; padding: 20px; position: relative;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center;
            border-bottom: 4px solid transparent; height: 100%;
        }
        .card-blue { border-bottom-color: #3b82f6; }
        .card-red { border-bottom-color: #ef4444; }
        .card-yellow { border-bottom-color: #f59e0b; }
        .card-green { border-bottom-color: #10b981; }
        .dash-value { font-size: 2.5rem; font-weight: 700; color: #333; line-height: 1; }
        .dash-label { font-size: 0.9rem; color: #6b7280; margin-top: 5px; }
        .icon-circle { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .bg-blue-light { background-color: #e0f2fe; color: #3b82f6; }
        .bg-red-light { background-color: #fee2e2; color: #ef4444; }
        .bg-yellow-light { background-color: #fef3c7; color: #d97706; }
        .bg-green-light { background-color: #d1fae5; color: #10b981; }
        .section-card { background: #fff; border-radius: 8px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .section-header { font-size: 1.1rem; font-weight: 600; color: #374151; margin-bottom: 20px; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px; display: flex; align-items: center; gap: 10px; }
        .section-header i { color: #3b82f6; }
        .chart-container { position: relative; height: 250px; width: 100%; display: flex; justify-content: center; }
        .table-custom thead th { background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; font-weight: 600; font-size: 0.85rem; color: #6b7280; text-transform: uppercase; }
        .table-custom tbody td { vertical-align: middle; padding: 15px; font-size: 0.9rem; color: #1f2937; }
        .badge-sub { background-color: #ffedd5; color: #c2410c; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    </style>
</head>
<body>

    <?php include 'sidebar_user.php'; ?>

    <div class="main-content">
        <div class="mb-4">
            <h3 class="mb-1 text-dark" style="font-weight:700;">Dashboard Overview</h3>
            <p class="text-muted">ยินดีต้อนรับเข้าสู่ระบบบริหารจัดการโครงการและงานบริการ</p>
        </div>
        
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="dash-card card-blue">
                    <div>
                        <div class="dash-value"><?= $stats['pm_total'] ?></div>
                        <div class="dash-label">โครงการ PM ทั้งหมด</div>
                    </div>
                    <div class="icon-circle bg-blue-light">
                        <i class="fas fa-share-alt"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dash-card card-red">
                    <div>
                        <div class="dash-value"><?= $stats['service_pending'] ?></div>
                        <div class="dash-label">งานซ่อมที่รอดำเนินการ</div>
                    </div>
                    <div class="icon-circle bg-red-light">
                        <i class="fas fa-tools"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dash-card card-yellow">
                    <div>
                        <div class="dash-value"><?= $stats['device_total'] ?></div>
                        <div class="dash-label">อุปกรณ์ในระบบ</div>
                    </div>
                    <div class="icon-circle bg-yellow-light">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="dash-card card-green">
                    <div>
                        <div class="dash-value"><?= $stats['customer_total'] ?></div>
                        <div class="dash-label">ลูกค้าทั้งหมด</div>
                    </div>
                    <div class="icon-circle bg-green-light">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="section-card">
            <div class="section-header">
                <i class="fas fa-chart-pie"></i> สถานะโครงการ PM (PM Status)
            </div>
            <div class="chart-container">
                <canvas id="pmStatusChart"></canvas>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <i class="fas fa-history"></i> งานบริการล่าสุด (Recent Service Requests)
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>วันที่แจ้ง</th>
                            <th>ลูกค้า</th>
                            <th>ชื่อโครงการ/เรื่อง</th>
                            <th>สถานะ</th>
                            <th>ผู้รับผิดชอบ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($recent_services)): ?>
                            <tr><td colspan="5" class="text-center text-muted p-4">ไม่พบข้อมูลงานบริการล่าสุด</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_services as $row): ?>
                            <tr>
                                <td><?= $row['date'] ?></td>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($row['customer']) ?></td>
                                <td>
                                    <a href="#" class="text-decoration-none" style="color:#3b82f6; font-weight:500;">
                                        <?= $row['subject'] ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge-sub"><?= htmlspecialchars($row['status']) ?></span>
                                </td>
                                <td>
                                    <i class="fas fa-user-circle text-secondary"></i> <?= htmlspecialchars($row['responsible']) ?>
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

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const ctx = document.getElementById('pmStatusChart').getContext('2d');
            
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['In Progress', 'Completed', 'Pending'],
                    datasets: [{
                        data: <?= json_encode($chart_data) ?>,
                        backgroundColor: ['#2ecc71', '#3498db', '#e74c3c'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: { family: "'Sarabun', sans-serif", size: 12 }
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
<?php
// dashboard.php
session_start();
include_once 'auth.php';
require_once 'db.php';

// =======================================================
// 1. Fetch Data Logic
// =======================================================

// จำนวน PM Projects ทั้งหมด
$sql_pm_total = "SELECT COUNT(*) as total FROM pm_project";
$result_pm = $conn->query($sql_pm_total);
$pm_total = $result_pm->fetch_assoc()['total'];

// จำนวน Service Projects ที่ยังไม่ปิดงาน (end_date IS NULL)
$sql_service_active = "SELECT COUNT(*) as total FROM service_project WHERE end_date IS NULL";
$result_service = $conn->query($sql_service_active);
$service_active = $result_service->fetch_assoc()['total'];

// จำนวนลูกค้าทั้งหมด
$sql_customers = "SELECT COUNT(*) as total FROM customers";
$result_cust = $conn->query($sql_customers);
$customer_total = $result_cust->fetch_assoc()['total'];

// จำนวน Product (อุปกรณ์) ทั้งหมดในระบบ
$sql_products = "SELECT COUNT(*) as total FROM product";
$result_prod = $conn->query($sql_products);
$product_total = $result_prod->fetch_assoc()['total'];

// --- Data for Charts ---

// Chart 1: สถานะ PM Project
$sql_pm_status = "SELECT status, COUNT(*) as count FROM pm_project GROUP BY status";
$result_pm_status = $conn->query($sql_pm_status);
$pm_status_labels = [];
$pm_status_data = [];
while ($row = $result_pm_status->fetch_assoc()) {
    $pm_status_labels[] = $row['status'];
    $pm_status_data[] = $row['count'];
}

// Chart 2: สถานะ Service Project
$sql_service_status = "SELECT status, COUNT(*) as count FROM service_project GROUP BY status";
$result_service_status = $conn->query($sql_service_status);
$service_labels = [];
$service_data = [];
while ($row = $result_service_status->fetch_assoc()) {
    $service_labels[] = $row['status'];
    $service_data[] = $row['count'];
}

// --- Fetch Recent Service Requests ---
$sql_recent_service = "SELECT s.*, c.customers_name 
                       FROM service_project s
                       JOIN customers c ON s.customers_id = c.customers_id
                       ORDER BY s.created_at DESC LIMIT 5";
$result_recent = $conn->query($sql_recent_service);

$conn->close();
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard | Management System</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="CSS/dashboard.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // กำหนด Global Variables ให้ dashboard.js เรียกใช้
        window.pmLabels = <?php echo json_encode($pm_status_labels); ?>;
        window.pmData = <?php echo json_encode($pm_status_data); ?>;

        window.serviceLabels = <?php echo json_encode($service_labels); ?>;
        window.serviceData = <?php echo json_encode($service_data); ?>;
    </script>

    <script src="js/dashboard.js"></script>
</head>

<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">

        <div class="dashboard-header">
            <div>
                <h1>Dashboard Overview</h1>
                <p>ยินดีต้อนรับเข้าสู่ระบบบริหารจัดการโครงการและงานบริการ</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card card-blue">
                <div class="stat-content">
                    <h3><?php echo number_format($pm_total); ?></h3>
                    <p>โครงการ PM ทั้งหมด</p>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="fas fa-project-diagram"></i>
                </div>
            </div>

            <div class="stat-card card-red">
                <div class="stat-content">
                    <h3><?php echo number_format($service_active); ?></h3>
                    <p>งานซ่อมที่รอดำเนินการ</p>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="fas fa-tools"></i>
                </div>
            </div>

            <div class="stat-card card-orange">
                <div class="stat-content">
                    <h3><?php echo number_format($product_total); ?></h3>
                    <p>อุปกรณ์ในระบบ</p>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="fas fa-cube"></i>
                </div>
            </div>

            <div class="stat-card card-green">
                <div class="stat-content">
                    <h3><?php echo number_format($customer_total); ?></h3>
                    <p>ลูกค้าทั้งหมด</p>
                </div>
                <div class="stat-icon-wrapper">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>

        <div class="charts-grid">

            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-pie"></i> สถานะโครงการ PM (PM Status)</h3>
                </div>
                <div class="chart-container">
                    <canvas id="pmStatusChart"></canvas>
                </div>
            </div>

            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-bar"></i> ประเภทการให้บริการ (Service Type)</h3>
                </div>
                <div class="chart-container">
                    <canvas id="serviceStatusChart"></canvas>
                </div>
            </div>

        </div>

        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-clock"></i> งานบริการล่าสุด (Recent Service Requests)</h3>
            </div>
            <div class="table-responsive">
                <table>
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
                        <?php if ($result_recent->num_rows > 0): ?>
                            <?php while ($row = $result_recent->fetch_assoc()):
                                // Determine Badge Color
                                $badgeClass = 'badge-onsite';
                                if ($row['status'] == 'Remote')
                                    $badgeClass = 'badge-remote';
                                if ($row['status'] == 'Subcontractor')
                                    $badgeClass = 'badge-sub';
                                ?>
                                <tr>
                                    <td data-label="วันที่แจ้ง">
                                        <div style="font-weight: 500; color: #333;">
                                            <?php echo date('d/m/Y', strtotime($row['start_date'])); ?>
                                        </div>
                                    </td>
                                    <td data-label="ลูกค้า"><?php echo htmlspecialchars($row['customers_name']); ?></td>
                                    <td data-label="โครงการ/เรื่อง" class="user-info">
                                        <span style="font-weight: 600; color: var(--primary-dark);">
                                            <?php echo htmlspecialchars($row['project_name']); ?>
                                        </span>
                                        <small><?php echo htmlspecialchars($row['equipment']); ?></small>
                                    </td>
                                    <td data-label="สถานะ">
                                        <span class="status-badge <?php echo $badgeClass; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td data-label="ผู้รับผิดชอบ"><i class="fas fa-user-circle" style="color: #ccc;"></i> Admin
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center; padding: 30px; color: #999;">
                                    ไม่มีข้อมูลงานบริการล่าสุด</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</body>

</html>
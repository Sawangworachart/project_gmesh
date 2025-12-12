<?php
// service_user.php
session_start();
include_once 'auth.php'; 
require_once 'db.php';

// --- ดึงข้อมูลจาก Database ---
$services = [];
$sql = "SELECT s.*, c.customers_name, c.agency 
        FROM service_project s 
        LEFT JOIN customers c ON s.customers_id = c.customers_id 
        ORDER BY s.created_at DESC";
$result = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($result)) {
    $services[] = [
        'id' => '#'.$row['service_id'],
        'date' => date('d/m/Y', strtotime($row['start_date'])),
        'customer' => $row['customers_name'],
        'department' => $row['agency'] ?? '-',
        'project_name' => $row['project_name'],
        'device_model' => $row['equipment'],
        'symptom' => $row['symptom'],
        'solution' => $row['action_taken'] ?? 'รอดำเนินการ',
        'status' => $row['status']
    ];
}

// Stats Logic
$stats = [
    'total' => count($services),
    'onsite' => 0,
    'remote' => 0,
    'subcon' => 0
];

foreach ($services as $job) {
    if ($job['status'] == 'On-site') $stats['onsite']++;
    elseif ($job['status'] == 'Remote') $stats['remote']++;
    elseif ($job['status'] == 'Subcontractor' || $job['status'] == 'Sub-con') $stats['subcon']++;
}

function getStatusBadge($status) {
    switch ($status) {
        case 'On-site': return 'bg-info';
        case 'Remote': return 'bg-purple';
        case 'Subcontractor': 
        case 'Sub-con': return 'bg-warning';
        default: return 'bg-secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>User: Service Project</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style_user.css">

    <style>
        .stat-card {
            background: #fff; padding: 20px; border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-left: 5px solid #ccc; height: 100%;
        }
        .stat-card h5 { font-size: 0.9rem; color: #6b7280; margin-bottom: 10px; font-weight: 500; }
        .stat-card .value { font-size: 2.2rem; font-weight: bold; color: #333; margin: 0; line-height: 1; }
        .border-blue { border-left-color: #3b82f6; }
        .border-cyan { border-left-color: #0ea5e9; }
        .border-purple { border-left-color: #a855f7; }
        .border-orange { border-left-color: #f97316; }
        .text-purple { color: #a855f7; }
        .bg-purple { background-color: #a855f7; color: #fff; }
        .customer-name { font-weight: 600; display: block; color: #111; }
        .dept-name { font-size: 0.85rem; color: #6b7280; }
        .project-title { font-weight: 600; color: #3b82f6; display: block; margin-bottom: 2px; }
        .device-info { font-size: 0.85rem; color: #4b5563; }
        .symptom-text { color: #dc2626; font-size: 0.9rem; display: block; margin-bottom: 2px; }
        .solution-text { color: #10b981; font-size: 0.9rem; display: block; }
    </style>
</head>
<body>

    <?php include 'sidebar_user.php'; ?>

    <div class="main-content">
        <h4 class="page-title"><i class="fas fa-tools"></i> Service Project</h4>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card border-blue">
                    <h5>งานทั้งหมด</h5>
                    <p class="value"><?= $stats['total'] ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-cyan">
                    <h5>On-site</h5>
                    <p class="value text-info"><?= $stats['onsite'] ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-purple">
                    <h5>Remote</h5>
                    <p class="value text-purple"><?= $stats['remote'] ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card border-orange">
                    <h5>Subcontractor</h5>
                    <p class="value text-warning"><?= $stats['subcon'] ?></p>
                </div>
            </div>
        </div>

        <div class="table-card">
            <div class="d-flex justify-content-end mb-3">
                <div class="search-wrapper" style="margin-left:auto;">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="ค้นหาลูกค้า, อาการ..." onkeyup="searchTable('serviceTable', 'searchInput')">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle" id="serviceTable">
                    <thead>
                        <tr>
                            <th width="5%">ID</th>
                            <th width="10%">วันที่</th>
                            <th width="20%">ลูกค้า</th>
                            <th width="25%">โครงการ / อุปกรณ์</th>
                            <th width="25%">อาการ / การดำเนินการ</th>
                            <th width="10%">สถานะ</th>
                            <th width="5%" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $row): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= $row['date'] ?></td>
                            <td>
                                <span class="customer-name"><?= htmlspecialchars($row['customer']) ?></span>
                                <span class="dept-name"><?= htmlspecialchars($row['department']) ?></span>
                            </td>
                            <td>
                                <span class="project-title"><?= htmlspecialchars($row['project_name']) ?></span>
                                <span class="device-info"><i class="fas fa-server"></i> <?= htmlspecialchars($row['device_model']) ?></span>
                            </td>
                            <td>
                                <span class="symptom-text"><?= htmlspecialchars($row['symptom']) ?></span>
                                <span class="solution-text"><i class="fas fa-check"></i> <?= htmlspecialchars($row['solution']) ?></span>
                            </td>
                            <td>
                                <span class="badge <?= getStatusBadge($row['status']) ?>">
                                    <i class="fas fa-user-hard-hat"></i> <?= $row['status'] ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button class="btn-view"><i class="fas fa-eye"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script src="js/main_user.js"></script>
</body>
</html>
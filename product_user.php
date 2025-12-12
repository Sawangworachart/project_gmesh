<?php
session_start();
include_once 'auth.php'; 
require_once 'db.php';

// ดึงข้อมูลสินค้า/อุปกรณ์จาก Database
$products = [];
$sql = "SELECT p.*, c.customers_name, c.agency 
        FROM product p 
        LEFT JOIN customers c ON p.customers_id = c.customers_id 
        ORDER BY p.product_id DESC";
$result = mysqli_query($conn, $sql);

while($row = mysqli_fetch_assoc($result)) {
    $products[] = [
        'id' => $row['product_id'],
        'customer' => $row['customers_name'],
        'department' => $row['agency'] ?? '-',
        'device_name' => $row['device_name'],
        'sn' => $row['serial_number'],
        'contact' => $row['phone'],
        'address' => $row['address'],
        'symptom' => $row['repair_details']
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>User: Product Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style_user.css">
</head>
<body>
    <?php include 'sidebar_user.php'; ?>

    <div class="main-content">
        <h4 class="page-title"><i class="fas fa-microchip"></i> Product Management</h4>

        <div class="content-card">
            <div style="display:flex; align-items:center; gap: 20px; margin-bottom:15px;">
                <h5 style="margin:0; white-space: nowrap;">รายการอุปกรณ์ทั้งหมด</h5>
                <div class="search-wrapper" style="margin-left:0; width: 300px;"> <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="ค้นหาชื่อ, S/N..." onkeyup="searchTable('productTable', 'searchInput')">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table" id="productTable">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="20%">ลูกค้า</th>
                            <th width="15%">อุปกรณ์ (Device)</th>
                            <th width="15%">Serial Number</th>
                            <th width="20%">เบอร์โทร / ที่อยู่</th>
                            <th width="20%">อาการ / รายละเอียดซ่อม</th>
                            <th width="5%" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $row): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td>
                                <span class="fw-bold"><?= htmlspecialchars($row['customer']) ?></span><br>
                                <small class="text-muted"><?= htmlspecialchars($row['department']) ?></small>
                            </td>
                            <td><span class="badge" style="background:#e3f2fd; color:#0d6efd;"><?= htmlspecialchars($row['device_name']) ?></span></td>
                            <td><?= htmlspecialchars($row['sn']) ?></td>
                            <td>
                                <div><i class="fas fa-phone-alt text-primary"></i> <?= htmlspecialchars($row['contact']) ?></div>
                                <div style="margin-top:2px; font-size:0.8rem; color:#666;"><i class="fas fa-map-marker-alt text-danger"></i> <?= htmlspecialchars($row['address']) ?></div>
                            </td>
                            <td><span style="color:#555;"><?= htmlspecialchars($row['symptom']) ?></span></td>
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
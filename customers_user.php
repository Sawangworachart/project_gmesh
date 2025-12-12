<?php
session_start();
include_once 'auth.php';
require_once 'db.php';

// ดึงข้อมูลลูกค้าจาก Database
$customers_data = [];
$sql = "SELECT * FROM customers ORDER BY customers_name ASC";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $customers_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>User: ข้อมูลลูกค้า</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/style_user.css">
</head>

<body>
    <?php include 'sidebar_user.php'; ?>

    <div class="main-content">
        <h1 class="page-title"><i class="fas fa-address-book" style="color:var(--blue-header)"></i> จัดการข้อมูลลูกค้า
        </h1>

        <div class="content-card">
            <div class="search-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="ค้นหาชื่อ, เบอร์โทร..."
                    onkeyup="searchTable('customerTable', 'searchInput')">
            </div>

            <div class="table-responsive">
                <table class="table" id="customerTable">
                    <thead>
                        <tr>
                            <th width="5%">ลำดับ</th>
                            <th width="20%">ชื่อบริษัท</th>
                            <th width="15%">หน่วยงาน</th>
                            <th width="15%">ผู้ติดต่อ</th>
                            <th width="12%">เบอร์โทร</th>
                            <th width="25%">ที่อยู่</th>
                            <th width="8%">จังหวัด</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers_data)): ?>
                            <tr>
                                <td colspan="7" class="text-center" style="padding:20px; color:#999;">ไม่พบข้อมูลลูกค้า</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($customers_data as $index => $row): ?>
                                <tr>
                                    <td style="text-align:center; color:#999;"><?= $index + 1 ?></td>
                                    <td class="fw-bold text-primary"><?= htmlspecialchars($row['customers_name']) ?></td>
                                    <td><?= htmlspecialchars($row['agency']) ?></td>
                                    <td><i class="fas fa-user-circle text-muted"></i>
                                        <?= htmlspecialchars($row['contact_name']) ?></td>
                                    <td><?= htmlspecialchars($row['phone']) ?></td>
                                    <td><?= htmlspecialchars($row['address']) ?></td>
                                    <td><?= htmlspecialchars($row['province']) ?></td>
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
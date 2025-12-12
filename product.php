<?php
// product.php
session_start();
include_once 'auth.php'; 
require_once 'db.php'; // เชื่อมต่อฐานข้อมูล (สมมติว่าใช้ MySQLi)

// --------------------------------------------------------------------------
//  1. API HANDLER (สำหรับ AJAX Request)
// --------------------------------------------------------------------------
if (isset($_GET['api']) && $_GET['api'] == 'true') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    try {
        // --- 1.1 อ่านข้อมูลทั้งหมด (Read All) ---
        if ($action == 'fetch_all') {
            // Join ตาราง customers เพื่อเอาชื่อลูกค้ามาแสดง
            $sql = "SELECT p.*, c.customers_name, c.agency 
                    FROM product p 
                    LEFT JOIN customers c ON p.customers_id = c.customers_id 
                    ORDER BY p.product_id DESC";
            $result = mysqli_query($conn, $sql);
            $data = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }

        // --- 1.2 อ่านข้อมูลรายตัว (Read Single) ---
        if ($action == 'fetch_single') {
            $id = intval($_GET['id']);
            $sql = "SELECT * FROM product WHERE product_id = $id";
            $result = mysqli_query($conn, $sql);
            $row = mysqli_fetch_assoc($result);
            echo json_encode(['success' => true, 'data' => $row]);
            exit;
        }

        // --- 1.3 บันทึกข้อมูล (Create / Update) ---
        if ($action == 'save') {
            $product_id = intval($_POST['product_id']);
            
            // รับค่าและป้องกัน SQL Injection
            $customers_id = intval($_POST['customers_id']);
            $device_name = mysqli_real_escape_string($conn, $_POST['device_name']);
            $serial_number = mysqli_real_escape_string($conn, $_POST['serial_number']);
            $phone = mysqli_real_escape_string($conn, $_POST['phone']);
            $address = mysqli_real_escape_string($conn, $_POST['address']);
            $repair_details = mysqli_real_escape_string($conn, $_POST['repair_details']);

            if ($product_id == 0) {
                // Insert
                $sql = "INSERT INTO product (customers_id, device_name, serial_number, phone, address, repair_details) 
                        VALUES ('$customers_id', '$device_name', '$serial_number', '$phone', '$address', '$repair_details')";
                $msg = "เพิ่มข้อมูลอุปกรณ์สำเร็จ";
            } else {
                // Update
                $sql = "UPDATE product SET 
                        customers_id='$customers_id', 
                        device_name='$device_name', 
                        serial_number='$serial_number', 
                        phone='$phone', 
                        address='$address', 
                        repair_details='$repair_details' 
                        WHERE product_id=$product_id";
                $msg = "แก้ไขข้อมูลเรียบร้อยแล้ว";
            }

            if (mysqli_query($conn, $sql)) {
                echo json_encode(['success' => true, 'message' => $msg]);
            } else {
                throw new Exception(mysqli_error($conn));
            }
            exit;
        }

        // --- 1.4 ลบข้อมูล (Delete) ---
        if ($action == 'delete') {
            $id = intval($_POST['id']);
            $sql = "DELETE FROM product WHERE product_id = $id";
            if (mysqli_query($conn, $sql)) {
                echo json_encode(['success' => true, 'message' => 'ลบข้อมูลเรียบร้อยแล้ว']);
            } else {
                throw new Exception(mysqli_error($conn));
            }
            exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// --- ดึงรายชื่อลูกค้าสำหรับ Dropdown ---
$customers_opt = [];
// สมมติว่า $conn ถูกกำหนดและมีการเชื่อมต่อฐานข้อมูล
if (isset($conn)) {
    $c_sql = "SELECT customers_id, customers_name, agency, phone, address FROM customers ORDER BY customers_name ASC";
    $c_query = mysqli_query($conn, $c_sql);
    while ($row = mysqli_fetch_assoc($c_query)) {
        $customers_opt[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/product.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script src="js/product.js"></script> 
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <h2><i class="fas fa-microchip"></i> Product Management</h2>
                <span>จัดการข้อมูลสินค้าและอุปกรณ์ที่รับซ่อม</span>
            </div>
            <button class="btn-add" onclick="openModal('create')">
                <i class="fas fa-plus"></i> เพิ่มอุปกรณ์ใหม่
            </button>
        </div>

        <div class="card">
            <div class="toolbar">
                <div style="font-weight: 600; color: #666;">รายการอุปกรณ์ทั้งหมด</div>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="ค้นหาชื่อ, S/N, หรือลูกค้า..." onkeyup="filterTable()">
                </div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="20%">ลูกค้า</th>
                            <th width="15%">อุปกรณ์ (Device)</th>
                            <th width="15%">Serial Number</th>
                            <th width="15%">เบอร์โทร / ที่อยู่</th>
                            <th width="20%">อาการ / รายละเอียดซ่อม</th>
                            <th width="10%" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan="7" class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> กำลังโหลดข้อมูล...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="productModal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle"><i class="fas fa-box-open"></i> เพิ่มข้อมูลอุปกรณ์</div>
                <button class="close-modal" onclick="closeModal()"><i class="fas fa-times"></i></button>
            </div>
            
            <form id="productForm">
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="product_id" value="0">
                    <input type="hidden" name="action" id="form_action" value="save">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>ลูกค้า (Customer) <span style="color:var(--danger)">*</span></label>
                            <select class="form-control" name="customers_id" id="customers_id" required>
                                <option value="">-- เลือกลูกค้า --</option>
                                <?php foreach($customers_opt as $cus): ?>
                                    <option value="<?= $cus['customers_id'] ?>" 
                                            data-phone="<?= htmlspecialchars($cus['phone'] ?? '') ?>" 
                                            data-address="<?= htmlspecialchars($cus['address'] ?? '') ?>">
                                        <?= $cus['customers_name'] ?> (<?= $cus['agency'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>ชื่ออุปกรณ์ (Device Name) <span style="color:var(--danger)">*</span></label>
                            <input type="text" class="form-control" name="device_name" id="device_name" placeholder="เช่น Notebook Dell, Printer..." required>
                        </div>

                        <div class="form-group">
                            <label>Serial Number (S/N)</label>
                            <input type="text" class="form-control" name="serial_number" id="serial_number" placeholder="ระบุเลขเครื่อง">
                        </div>
                        <div class="form-group">
                            <label>เบอร์โทรศัพท์ติดต่อ</label>
                            <input type="text" class="form-control" name="phone" id="phone" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="0xxxxxxxxx">
                        </div>

                        <div class="form-group form-full">
                            <label>ที่อยู่ / สถานที่ตั้งเครื่อง</label>
                            <input type="text" class="form-control" name="address" id="address" placeholder="ระบุที่อยู่หรือจุดติดตั้ง...">
                        </div>

                        <div class="form-group form-full">
                            <label>รายละเอียดการซ่อม / อาการเสีย</label>
                            <textarea class="form-control" name="repair_details" id="repair_details" placeholder="ระบุอาการเสีย หรือสิ่งที่ต้องทำ..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">ยกเลิก</button>
                    <button type="submit" class="btn-save" id="saveBtn"><i class="fas fa-save"></i> บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
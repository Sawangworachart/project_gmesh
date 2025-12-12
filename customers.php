<?php
// customers.php
include_once 'auth.php'; 
include_once 'db.php'; 

// --------------------------------------------------------------------------------
// 1. PHP BACKEND LOGIC (AJAX)
// --------------------------------------------------------------------------------
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    // --- Create / Update / Delete ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        
        $customers_id = (isset($_POST['customers_id']) && is_numeric($_POST['customers_id'])) ? (int)$_POST['customers_id'] : 0;
        $customers_name = mysqli_real_escape_string($conn, $_POST['customers_name'] ?? '');
        $agency = mysqli_real_escape_string($conn, $_POST['agency'] ?? '');
        $contact_name = mysqli_real_escape_string($conn, $_POST['contact_name'] ?? '');
        $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
        $address = mysqli_real_escape_string($conn, $_POST['address'] ?? '');
        $province = mysqli_real_escape_string($conn, $_POST['province'] ?? '');
        
        if ($action === 'create' || $action === 'update') {
            if ($action === 'create') {
                $sql = "INSERT INTO `customers` (`customers_name`, `agency`, `contact_name`, `phone`, `address`, `province`) 
                        VALUES ('$customers_name', '$agency', '$contact_name', '$phone', '$address', '$province')";
                $msg = 'เพิ่มลูกค้าใหม่เรียบร้อย';
            } else { 
                $sql = "UPDATE `customers` SET `customers_name`='$customers_name', `agency`='$agency', `contact_name`='$contact_name', `phone`='$phone', `address`='$address', `province`='$province' WHERE `customers_id`=$customers_id";
                $msg = 'อัปเดตข้อมูลเรียบร้อย';
            }
            if (mysqli_query($conn, $sql)) echo json_encode(['status' => 'success', 'message' => $msg]);
            else echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
        } 
        elseif ($action === 'delete') {
            // [MODIFIED] รองรับทั้ง 'customers_id' และ 'id' (จาก global_delete.js)
            $delete_id = 0;
            if (isset($_POST['id'])) {
                $delete_id = (int)$_POST['id'];
            } elseif (isset($_POST['customers_id'])) {
                $delete_id = (int)$_POST['customers_id'];
            }

            if ($delete_id > 0) {
                $sql = "DELETE FROM `customers` WHERE `customers_id` = $delete_id";
                if (mysqli_query($conn, $sql)) {
                    // [MODIFIED] ส่ง key 'success' กลับไปเพื่อให้ตรงกับ global_delete.js
                    echo json_encode(['success' => true, 'status' => 'success', 'message' => 'ลบข้อมูลเรียบร้อย']);
                } else {
                    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'ไม่สามารถลบได้ (อาจมีข้อมูลเชื่อมโยง)']);
                }
            } else {
                 echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Invalid ID']);
            }
        }
        exit;
    } 
    
    // --- Read Single / Read All ---
    elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($action === 'fetch_single') {
            header('Content-Type: application/json');
            $id = (int)$_GET['id'];
            $res = mysqli_query($conn, "SELECT * FROM `customers` WHERE `customers_id` = $id");
            echo json_encode(mysqli_fetch_assoc($res));
        }
        elseif ($action === 'fetch_all') {
            header('Content-Type: text/html');
            $res = mysqli_query($conn, "SELECT * FROM customers ORDER BY customers_name ASC");
            if (mysqli_num_rows($res) > 0) {
                $i = 1;
                while($row = mysqli_fetch_assoc($res)) {
                    // [UPDATED] เพิ่ม data-label ในทุกคอลัมน์เพื่อรองรับ Responsive Table (CSS)
                    echo "<tr>
                        <td data-label='ลำดับ'>{$i}</td>
                        <td data-label='ชื่อบริษัท'><strong>".htmlspecialchars($row['customers_name'])."</strong></td>
                        <td data-label='หน่วยงาน'>".htmlspecialchars($row['agency'])."</td>
                        <td data-label='ผู้ติดต่อ'>".htmlspecialchars($row['contact_name'])."</td>
                        <td data-label='เบอร์โทร'>".htmlspecialchars($row['phone'])."</td>
                        <td data-label='ที่อยู่'>".htmlspecialchars($row['address'])."</td>
                        <td data-label='จังหวัด'>".htmlspecialchars($row['province'])."</td>
                        <td data-label='จัดการ' class='text-center action-cell'>
                            <button class='action-btn text-edit' onclick='openModal(\"edit\", {$row['customers_id']})'><i class='fas fa-pencil-alt'></i></button>
                            <button class='action-btn text-delete' onclick='deleteCustomer({$row['customers_id']})'><i class='fas fa-trash-alt'></i></button>
                        </td>
                    </tr>";
                    $i++;
                }
            } else {
                echo "<tr><td colspan='8' class='text-center' style='padding:30px; color:#ccc;'>ไม่พบข้อมูล</td></tr>";
            }
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลลูกค้า</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="CSS/customers.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script src="js/global_delete.js"></script>
    <script src="js/customers.js"></script> 
</head>
<body>

    <?php include_once 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <h2><i class="fas fa-users"></i> ข้อมูลลูกค้า</h2>
            </div>
            <button class="btn-add" onclick="openModal('create')">
                <i class="fas fa-plus-circle"></i> เพิ่มลูกค้าใหม่
            </button>
        </div>

        <div class="card">
            <div style="padding: 15px 25px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
                <div style="font-weight:600; color:#555;"> รายการลูกค้าทั้งหมด</div>
                <div class="search-box">
                    <input type="text" id="searchInput" class="search-input" placeholder="ค้นหาลูกค้า..." onkeyup="filterTable()">
                    <i class="fas fa-search" style="padding:8px; color:#888;"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th width="5%">ลำดับ</th>
                            <th width="20%">ชื่อบริษัท</th>
                            <th width="15%">หน่วยงาน</th>
                            <th width="15%">ผู้ติดต่อ</th>
                            <th width="12%">เบอร์โทร</th>
                            <th width="20%">ที่อยู่</th>
                            <th width="8%">จังหวัด</th>
                            <th width="5%" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan='8' class='text-center' style='padding:30px; color:#ccc;'><i class='fas fa-spinner fa-spin'></i> กำลังโหลดข้อมูล...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="customerModal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle"><i class="fas fa-user-plus"></i> เพิ่มลูกค้าใหม่</h3> 
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form id="customerForm">
                <div class="modal-body">
                    <input type="hidden" name="customers_id" id="customers_id">
                    <input type="hidden" name="action" id="form_action">

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">ชื่อบริษัท/หน่วยงาน <span style="color:red">*</span></label>
                            <input type="text" class="form-control" name="customers_name" id="customers_name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">หน่วยงาน/แผนก</label>
                            <input type="text" class="form-control" name="agency" id="agency">
                        </div>

                        <div class="form-group">
                            <label class="form-label">ชื่อผู้ติดต่อ <span style="color:red">*</span></label>
                            <input type="text" class="form-control" name="contact_name" id="contact_name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">เบอร์โทรศัพท์ <span style="color:red">*</span></label>
                            <input type="text" 
                                class="form-control" 
                                name="phone" 
                                id="phone" 
                                maxlength="10" 
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')" 
                                required>
                        </div>

                        <div class="form-group form-full">
                            <label class="form-label">ที่อยู่</label>
                            <input type="text" class="form-control" name="address" id="address">
                        </div>

                        <div class="form-group">
                            <label class="form-label">จังหวัด <span style="color:red">*</span></label>
                            <input type="text" class="form-control" name="province" id="province" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">ยกเลิก</button> 
                    <button type="submit" class="btn-save" id="saveBtn">
                        <i class="fas fa-save"></i> บันทึกข้อมูล
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
<?php
// pm_project.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

// เชื่อมต่อฐานข้อมูล
include_once 'auth.php'; 
require_once 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =======================================================
// 0. API Handler for AJAX Delete (ใช้สำหรับปุ่มลบใน JS)
// =======================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    ob_clean(); 
    header('Content-Type: application/json');
    
    $project_id = (int)$_POST['id'];
    $sql = "DELETE FROM pm_project WHERE pmproject_id = $project_id";
    
    if ($conn->query($sql) === TRUE) {
        echo json_encode(['success' => true, 'message' => 'ลบโครงการเรียบร้อยแล้ว']);
    } else {
        echo json_encode(['success' => false, 'message' => 'ข้อผิดพลาด: ' . $conn->error]);
    }
    exit(); 
}
// =======================================================

$message = '';

// --- 1. Create/Update Logic (ใช้ HTML Form POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['action'])) { 
    $project_id = (isset($_POST['pmproject_id']) && $_POST['pmproject_id'] != '') ? (int)$_POST['pmproject_id'] : 0;
    
    // รับค่าและป้องกัน SQL Injection
    $project_name = mysqli_real_escape_string($conn, $_POST['project_name']);
    $customers_id = (int)$_POST['customers_id'];
    $responsible_person = mysqli_real_escape_string($conn, $_POST['responsible_person']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $number = mysqli_real_escape_string($conn, $_POST['number']);
    $contract_period = mysqli_real_escape_string($conn, $_POST['contract_period']);
    $going_ma = mysqli_real_escape_string($conn, $_POST['going_ma']); 
    $deliver_work_date = mysqli_real_escape_string($conn, $_POST['deliver_work_date']);
    $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);

    if ($project_id > 0) {
        // UPDATE
        $sql = "UPDATE pm_project SET 
                project_name = '$project_name', customers_id = $customers_id, 
                responsible_person = '$responsible_person', status = '$status', 
                number = '$number', contract_period = '$contract_period', 
                going_ma = '$going_ma', 
                deliver_work_date = '$deliver_work_date', end_date = '$end_date'
                WHERE pmproject_id = $project_id";
        $action_msg = "แก้ไข";
    } else {
        // CREATE
        $sql = "INSERT INTO pm_project (project_name, customers_id, responsible_person, status, number, contract_period, going_ma, deliver_work_date, end_date) 
                VALUES ('$project_name', $customers_id, '$responsible_person', '$status', '$number', '$contract_period', '$going_ma', '$deliver_work_date', '$end_date')";
        $action_msg = "เพิ่ม";
    }

    if (mysqli_query($conn, $sql)) {
        $_SESSION['message'] = "<div class='alert success'><i class='fas fa-check-circle'></i> {$action_msg}ข้อมูลโครงการสำเร็จแล้ว</div>";
    } else {
        $_SESSION['message'] = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> ข้อผิดพลาดในการ{$action_msg}ข้อมูล: " . mysqli_error($conn) . "</div>";
    }
    header("Location: pm_project.php"); // Redirect เพื่อป้องกันการ Submit ซ้ำ
    exit();
}

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// --------------------------------------------------------------------------
// 2. Read/Search Logic & Fetch Customer Data
// --------------------------------------------------------------------------
$search_query = "";
$where_clause = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search']);
    $where_clause = "WHERE project_name LIKE '%$search_query%' OR responsible_person LIKE '%$search_query%'";
}

$sql_read = "SELECT p.*, c.customers_name 
             FROM pm_project p 
             LEFT JOIN customers c ON p.customers_id = c.customers_id 
             $where_clause ORDER BY p.pmproject_id DESC";
$result_read = mysqli_query($conn, $sql_read);
$all_projects = mysqli_fetch_all($result_read, MYSQLI_ASSOC);

$customers = [];
$sql_customers = "SELECT customers_id, customers_name, agency FROM customers ORDER BY customers_name ASC";
$result_customers = mysqli_query($conn, $sql_customers);
if ($result_customers) {
    while ($row = mysqli_fetch_assoc($result_customers)) {
        $customers[] = $row;
    }
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PM Project Management</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="CSS/pm_project.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/global_delete.js"></script>
    <script src="js/pm_project.js"></script> 
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        
        <div class="page-header">
            <div class="page-title">
                <h2><i class="fas fa-project-diagram"></i> PM Projects</h2>
                <span>บริหารจัดการข้อมูลโครงการ Preventive Maintenance</span>
            </div>
        </div>
        
        <?php echo $message; ?>

        <div class="toolbar">
            <button onclick="openModal('add')" class="btn-add">
                <i class="fas fa-plus"></i> เพิ่มโครงการใหม่
            </button>
            
            <form method="get" action="pm_project.php" class="search-box">
                <input type="text" name="search" placeholder="ค้นหาชื่อโครงการ หรือ ผู้รับผิดชอบ..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>โครงการ / Project No.</th>
                            <th>ลูกค้า / Agency</th>
                            <th>ผู้รับผิดชอบ</th>
                            <th>สถานะ</th>
                            <th>ระยะเวลาสัญญา</th>
                            <th>รายละเอียด MA</th>
                            <th>วันเริ่ม/สิ้นสุด</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($all_projects) > 0): ?>
                            <?php foreach ($all_projects as $row): 
                                $statusClass = ($row["status"] == 'In Progress') ? 'bg-progress' : (($row["status"] == 'Completed') ? 'bg-completed' : 'bg-pending');
                                $statusText = ($row["status"] == 'In Progress') ? 'กำลังดำเนินการ' : (($row["status"] == 'Completed') ? 'เสร็จสมบูรณ์' : 'รอดำเนินการ');
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600; color: var(--primary-dark);"><?php echo htmlspecialchars($row["project_name"]); ?></div>
                                        <small style="color: #888;"><i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($row["number"]); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($row["customers_name"] ?? 'ไม่พบข้อมูล'); ?></td>
                                    <td><i class="fas fa-user-circle" style="color:#ccc"></i> <?php echo htmlspecialchars($row["responsible_person"]); ?></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                    <td><?php echo htmlspecialchars($row["contract_period"]); ?></td>
                                    <td>
                                        <div style="font-size: 0.9rem; line-height: 1.4; color:#666; max-width: 300px; white-space: normal;">
                                            <?php echo nl2br(htmlspecialchars($row["going_ma"])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.85rem;">
                                            <div><i class="fas fa-truck text-edit"></i> <?php echo htmlspecialchars($row["deliver_work_date"]); ?></div>
                                            <div style="margin-top:4px;"><i class="fas fa-flag-checkered text-delete"></i> <?php echo htmlspecialchars($row["end_date"]); ?></div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button onclick="openViewModal('ma_detail.php', <?php echo $row['pmproject_id']; ?>)" class="action-btn" style="color: #17a2b8;" title="ดูและคำนวณรอบ MA">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        
                                        <button onclick="openModal('edit', <?php echo $row["pmproject_id"]; ?>)" class="action-btn text-edit" title="แก้ไข">
                                            <i class="fas fa-pencil-alt"></i>
                                        </button>
                                        
                                        <button onclick="deleteProject(<?php echo $row['pmproject_id']; ?>)" class="action-btn text-delete" title="ลบ">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="no-data">
                                    <i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 15px; display:block; color: #eee;"></i>
                                    ไม่พบข้อมูลโครงการ
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div> 
    
    <div id="projectModal" class="modal-overlay">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">จัดการโครงการ</h3>
                <button class="close-modal" onclick="closeModal()"><i class="fas fa-times"></i></button>
            </div>
            
            <form id="projectForm" method="post" action="pm_project.php">
                <div class="modal-body">
                    <input type="hidden" name="pmproject_id" id="pmprojectIdInput" value="">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">ชื่อโครงการ <span style="color:red">*</span></label>
                            <input type="text" name="project_name" id="project_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">เลขที่โครงการ (Project No.)</label>
                            <input type="text" name="number" id="number" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">ลูกค้า <span style="color:red">*</span></label>
                            <select name="customers_id" id="customers_id" class="form-control" required>
                                <option value="">-- เลือกลูกค้า --</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo htmlspecialchars($customer['customers_id']); ?>">
                                        <?php echo htmlspecialchars($customer['customers_name']) . " (" . htmlspecialchars($customer['agency'] ?? ''); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">ผู้รับผิดชอบ</label>
                            <input type="text" name="responsible_person" id="responsible_person" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">สถานะ</label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="In Progress">In Progress (กำลังดำเนินการ)</option>
                                <option value="Completed">Completed (เสร็จสมบูรณ์)</option>
                                <option value="Pending">Pending (รอดำเนินการ)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">ระยะเวลาสัญญา</label>
                            <input type="text" name="contract_period" id="contract_period" class="form-control" placeholder="เช่น 1 ปี, 6 เดือน" required>
                        </div>

                        <div class="form-group form-full">
                            <label class="form-label">รายละเอียดการไป MA / รอบการเข้า</label>
                            <textarea name="going_ma" id="going_ma" class="form-control" rows="3" placeholder="ระบุเช่น: เข้า MA ทุก 3 เดือน"></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">วันที่ส่งมอบงาน</label>
                            <input type="date" name="deliver_work_date" id="deliver_work_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">วันที่สิ้นสุดสัญญา</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">ยกเลิก</button>
                    <button type="submit" id="submitButton" class="btn-save"><i class="fas fa-save"></i> บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>

    <div id="viewModal" class="modal-overlay" style="z-index: 1050;">
        <div class="modal-box" style="max-width: 95%; width: 1200px; height: 90vh; display: flex; flex-direction: column;">
            <div class="modal-header">
                <h3><i class="fas fa-eye"></i> รายละเอียดการ MA (Auto Calculation)</h3>
                <button class="close-modal" onclick="closeViewModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" style="padding: 0; flex: 1; overflow: hidden;">
                <iframe id="viewFrame" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>
    
    <script>
        window.ALL_PROJECTS_DATA = <?php echo json_encode($all_projects); ?>; 
        window.TODAY_DATE_PHP = '<?php echo date('Y-m-d'); ?>';

        // --- Script สำหรับ View Modal (แก้ไขใหม่) ---
        // รับค่า id โปรเจคเข้ามาด้วย เพื่อส่งไปคำนวณที่ ma_detail.php
        function openViewModal(url, projectId) {
            const modal = document.getElementById('viewModal');
            const iframe = document.getElementById('viewFrame');
            
            // ถ้ามี projectId ให้ส่งไปกับ URL
            if (projectId) {
                iframe.src = url + '?id=' + projectId;
            } else {
                iframe.src = url;
            }
            
            // แสดง Modal
            modal.style.display = 'flex';
        }

        function closeViewModal() {
            const modal = document.getElementById('viewModal');
            const iframe = document.getElementById('viewFrame');
            
            modal.style.display = 'none';
            // ล้าง src เพื่อหยุดการทำงานของ iframe เมื่อปิด
            iframe.src = ''; 
        }

        // ปิด Modal เมื่อคลิกพื้นที่ว่างข้างนอก
        document.getElementById('viewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewModal();
            }
        });
    </script>
    
</body>
</html>
<?php
// service_project.php
session_start();
include_once 'auth.php'; 
require_once 'db.php'; 

// --------------------------------------------------------------------------
//  API HANDLER (ส่วน Backend เหมือนเดิมทุกประการ)
// --------------------------------------------------------------------------
if (isset($_GET['api']) && $_GET['api'] == 'true') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    try {
        if ($action == 'fetch_all') {
            $sql = "SELECT s.*, c.customers_name, c.agency, c.phone 
                    FROM service_project s 
                    JOIN customers c ON s.customers_id = c.customers_id 
                    ORDER BY s.start_date DESC, s.service_id DESC";
            $result = $conn->query($sql);
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }
        
        if ($action == 'fetch_status_summary') {
            $sql = "SELECT status, COUNT(*) as count FROM service_project GROUP BY status";
            $result = $conn->query($sql);
            $summary = ['On-site' => 0, 'Remote' => 0, 'Subcontractor' => 0, 'Total' => 0]; 
            $total_count = 0;
            while ($row = $result->fetch_assoc()) {
                $status_key = $row['status'];
                $count = (int)$row['count'];
                if (isset($summary[$status_key])) {
                    $summary[$status_key] = $count;
                }
                $total_count += $count;
            }
            $summary['Total'] = $total_count;
            echo json_encode(['success' => true, 'data' => $summary]);
            exit;
        }

        if ($action == 'fetch_single') {
            $id = intval($_GET['id']);
            $sql = "SELECT * FROM service_project WHERE service_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            echo json_encode(['success' => true, 'data' => $result]);
            exit;
        }

        if ($action == 'save') {
            $id = intval($_POST['service_id']);
            $customers_id = intval($_POST['customers_id']);
            $project_name = $_POST['project_name'];
            $equipment = $_POST['equipment'];
            $symptom = $_POST['symptom'];
            $action_taken = $_POST['action_taken'];
            $status = $_POST['status']; 
            $start_date = $_POST['start_date'];
            $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;

            if ($id == 0) {
                $sql = "INSERT INTO service_project (customers_id, project_name, equipment, symptom, action_taken, status, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssssss", $customers_id, $project_name, $equipment, $symptom, $action_taken, $status, $start_date, $end_date);
            } else {
                $sql = "UPDATE service_project SET customers_id=?, project_name=?, equipment=?, symptom=?, action_taken=?, status=?, start_date=?, end_date=? WHERE service_id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssssssi", $customers_id, $project_name, $equipment, $symptom, $action_taken, $status, $start_date, $end_date, $id);
            }

            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'บันทึกข้อมูลเรียบร้อยแล้ว']);
            } else {
                throw new Exception($stmt->error);
            }
            exit;
        }

        if ($action == 'delete') {
            $id = intval($_POST['id']);
            $sql = "DELETE FROM service_project WHERE service_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'ลบข้อมูลเรียบร้อยแล้ว']);
            } else {
                throw new Exception($stmt->error);
            }
            exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

$customers_opt = [];
$c_sql = "SELECT customers_id, customers_name, agency FROM customers ORDER BY customers_name ASC";
$c_query = $conn->query($c_sql);
while ($row = $c_query->fetch_assoc()) {
    $customers_opt[] = $row;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Project Management</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="CSS/service_project.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script src="js/global_delete.js"></script>
    <script src="js/service_project.js"></script>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <h2>Service Project</h2>
                <span>จัดการข้อมูลงานบริการและซ่อมบำรุง</span>
            </div>
            <button class="action-btn" onclick="openModal()"> 
                <i class="fas fa-plus"></i> เปิดงานบริการใหม่
            </button>
        </div>

        <div class="status-cards">
            <div class="status-card card-total" id="cardTotal">
                <h4>งานทั้งหมด</h4>
                <div class="count"><i class="fas fa-spinner fa-spin fa-sm"></i></div>
            </div>
            <div class="status-card card-onsite" id="cardOnsite">
                <h4>On-site (แก้ไขหน้างาน)</h4>
                <div class="count"><i class="fas fa-spinner fa-spin fa-sm"></i></div>
            </div>
            <div class="status-card card-remote" id="cardRemote">
                <h4>Remote (แก้ไขโดยไม่ต้องเข้าหน้างาน)</h4>
                <div class="count"><i class="fas fa-spinner fa-spin fa-sm"></i></div>
            </div>
            <div class="status-card card-sub" id="cardSub">
                <h4>Subcontractor (แจ้ง Sub เข้าดำเนินการ)</h4>
                <div class="count"><i class="fas fa-spinner fa-spin fa-sm"></i></div>
            </div>
        </div>

        <div class="card">
            <div class="table-filter">
                <i class="fas fa-search" style="align-self: center; color: #999;"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="ค้นหาชื่อลูกค้า, โครงการ, หรืออาการเสีย..." onkeyup="filterTable()">
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th width="5%">ID</th>
                            <th width="10%">วันที่</th>
                            <th width="20%">ลูกค้า</th>
                            <th width="20%">โครงการ / อุปกรณ์</th>
                            <th width="25%">อาการ / การดำเนินการ</th>
                            <th width="15%">สถานะ (Status)</th> 
                            <th width="5%" class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <tr><td colspan="7" class="loading"><i class="fas fa-spinner fa-spin"></i> กำลังโหลดข้อมูล...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="serviceModal">
        <div class="modal-box">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle">เพิ่มข้อมูลงานบริการ</div>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form id="serviceForm" onsubmit="saveData(event)"> 
                <input type="hidden" id="service_id" name="service_id" value="0">
                
                <div class="form-row">
                    <div class="col">
                        <div class="form-group">
                            <label class="form-label">ลูกค้า <span style="color:red">*</span></label>
                            <select class="form-control" id="customers_id" name="customers_id" required>
                                <option value="">-- เลือกลูกค้า --</option>
                                <?php foreach($customers_opt as $cus): ?>
                                    <option value="<?= $cus['customers_id'] ?>"><?= $cus['customers_name'] ?> (<?= $cus['agency'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col">
                         <div class="form-group">
                            <label class="form-label">ชื่อโครงการ</label>
                            <input type="text" class="form-control" id="project_name" name="project_name" placeholder="เช่น MA 2024" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">อุปกรณ์ (Equipment)</label>
                    <input type="text" class="form-control" id="equipment" name="equipment" placeholder="ระบุชื่อรุ่น/S/N" required>
                </div>

                <div class="form-group">
                    <label class="form-label">อาการที่แจ้ง (Symptom)</label>
                    <textarea class="form-control" id="symptom" name="symptom" rows="2" placeholder="รายละเอียดอาการเสีย..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">การดำเนินการแก้ไข (Action Taken)</label>
                    <textarea class="form-control" id="action_taken" name="action_taken" rows="2" placeholder="ผลการตรวจสอบ หรือสิ่งที่ทำไปแล้ว..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" style="color: var(--primary); font-weight:600;">สถานะ / รูปแบบการให้บริการ <span style="color:red">*</span></label>
                    <select class="form-control" id="status" name="status" required style="border-left: 4px solid var(--primary); background-color: #fcfcfc;">
                        <option value="">-- ระบุสถานะ --</option>
                        <option value="On-site">1. ดำเนินการแก้ไขหน้างาน (On-site)</option>
                        <option value="Remote">2. แก้ไขโดยไม่ต้องเข้าหน้างาน (Remote/Call)</option>
                        <option value="Subcontractor">3. แจ้ง Sub เข้าดำเนินการ (Subcontractor)</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="col">
                        <label class="form-label">วันที่รับเรื่อง</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col">
                        <label class="form-label">วันที่ปิดงาน (ถ้ามี)</label>
                        <input type="date" class="form-control" id="end_date" name="end_date">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">ยกเลิก</button>
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> บันทึกข้อมูล</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
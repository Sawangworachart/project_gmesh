<?php
// index.php

// 1. เชื่อมต่อฐานข้อมูล (จำเป็นสำหรับดึงข้อมูล MA)
require_once 'db.php';

// ==========================================
// ส่วนที่ 1: Logic เดิม (จัดการ JSON Reminders)
// ==========================================
$file = 'reminders.json';
$reminders = array();
$success_message = null;
$error_message = null;

// ฟังก์ชันช่วยหา ID ถัดไป
function get_next_id($reminders)
{
    if (empty($reminders))
        return 1;
    $max_id = max(array_column($reminders, 'id'));
    return $max_id + 1;
}

// โหลดข้อมูลจากไฟล์ JSON
if (file_exists($file)) {
    $json_content = file_get_contents($file);
    $reminders = json_decode($json_content, true);
    if (!is_array($reminders))
        $reminders = array();
}

// จัดการ Form POST (เพิ่ม/ลบ/แก้ไข Reminder ทั่วไป)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $new_reminder = [
                'id' => get_next_id($reminders),
                'title' => $_POST['title'],
                'details' => $_POST['details'],
                'reminder_date' => $_POST['reminder_date']
            ];
            $reminders[] = $new_reminder;
            file_put_contents($file, json_encode($reminders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $success_message = "เพิ่มการแจ้งเตือนสำเร็จ";
        } elseif ($_POST['action'] === 'delete') {
            $id_to_delete = $_POST['id'];
            $reminders = array_filter($reminders, function ($item) use ($id_to_delete) {
                return $item['id'] != $id_to_delete;
            });
            $reminders = array_values($reminders);
            file_put_contents($file, json_encode($reminders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $success_message = "ลบการแจ้งเตือนสำเร็จ";
        } elseif ($_POST['action'] === 'edit') {
            $id_to_edit = $_POST['id'];
            foreach ($reminders as &$item) {
                if ($item['id'] == $id_to_edit) {
                    $item['title'] = $_POST['title'];
                    $item['details'] = $_POST['details'];
                    $item['reminder_date'] = $_POST['reminder_date'];
                    break;
                }
            }
            file_put_contents($file, json_encode($reminders, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $success_message = "แก้ไขข้อมูลสำเร็จ";
        }
    }
}

// ==========================================
// ส่วนที่ 2: [ใหม่] ดึงข้อมูล MA จาก Database
// ==========================================
// เงื่อนไข: แจ้งเตือนก่อน 1 สัปดาห์ (7 วัน)
// หากวันนี้ + 7 วัน = วันที่ MA -> ให้แจ้งเตือนวันนี้
$db_alerts = [];
if (isset($conn)) {
    // หาวันที่เป้าหมาย (อีก 7 วันข้างหน้า)
    $target_date = date('Y-m-d', strtotime('+7 days'));
    $today_date = date('Y-m-d');

    // Query: หาอันที่ ครบกำหนดอีก 7 วันข้างหน้า หรือ อันที่เลยกำหนดแล้วแต่ยังสถานะ Pending
    // เรา join กับ pm_project เพื่อเอาชื่อโครงการ
    $sql = "SELECT m.ma_date, p.project_name, m.note 
            FROM ma_schedule m 
            JOIN pm_project p ON m.pmproject_id = p.pmproject_id 
            WHERE m.ma_date = '$target_date' OR (m.ma_date < '$today_date' AND m.status = 'Pending')";

    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // คำนวณข้อความว่าเป็นแจ้งเตือนล่วงหน้า หรือ เลยกำหนด
            $is_overdue = ($row['ma_date'] < $today_date);
            $prefix = $is_overdue ? "[เลยกำหนด] " : "[แจ้งเตือนล่วงหน้า 1 สัปดาห์] ";
            $details_text = "กำหนดเข้า MA: " . $row['ma_date'] . " (" . $row['note'] . ")";

            $db_alerts[] = [
                'id' => 'db_' . uniqid(),
                'title' => $prefix . $row['project_name'],
                'details' => $details_text,
                'reminder_date' => date('Y-m-d'), // บังคับให้เป็นวันนี้ เพื่อให้ JS Popup ทำงานทันที
                'is_db' => true
            ];
        }
    }
}

// รวมข้อมูล: JSON Reminders + Database MA Alerts
$all_reminders_for_js = array_merge($reminders, $db_alerts);

?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบแจ้งเตือน (Reminder)</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.7.19/dist/css/tempus-dominus.min.css"
        rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Sarabun', sans-serif;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #eee;
            padding: 15px 20px;
            border-radius: 12px 12px 0 0 !important;
        }

        .btn-primary {
            background-color: #4e73df;
            border: none;
        }

        .reminder-item {
            border-left: 4px solid #4e73df;
            background: #fff;
            margin-bottom: 10px;
            padding: 15px;
            border-radius: 4px;
            transition: transform 0.2s;
        }

        .reminder-item:hover {
            transform: translateX(5px);
        }

        .reminder-db {
            border-left-color: #1cc88a;
            background-color: #f0fdf4;
        }

        /* สีพิเศษสำหรับ MA จาก DB */
        .date-badge {
            font-size: 0.85rem;
            color: #6c757d;
        }
    </style>
</head>

<body>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-dark"><i class="fas fa-bell text-primary"></i> รายการแจ้งเตือน</h2>
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> สร้างแจ้งเตือนใหม่
                    </button>
                </div>

                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body p-4">
                        <?php if (empty($all_reminders_for_js)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="far fa-calendar-times fa-3x mb-3"></i>
                                <p>ไม่มีรายการแจ้งเตือน</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($db_alerts as $alert): ?>
                                <div class="reminder-item reminder-db position-relative shadow-sm">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="mb-1 text-success"><i class="fas fa-database"></i>
                                                <?php echo htmlspecialchars($alert['title']); ?></h5>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($alert['details']); ?></p>
                                            <span class="date-badge"><i class="far fa-clock"></i> เตือนวันที่:
                                                <?php echo $alert['reminder_date']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php foreach ($reminders as $item): ?>
                                <div class="reminder-item position-relative shadow-sm">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="mb-1"><?php echo htmlspecialchars($item['title']); ?></h5>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($item['details']); ?></p>
                                            <span class="date-badge"><i class="far fa-clock"></i> เตือนวันที่:
                                                <?php echo $item['reminder_date']; ?></span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button class="btn btn-sm btn-outline-warning"
                                                onclick='openEditModal(<?php echo json_encode($item); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" onsubmit="return confirm('ยืนยันการลบ?');" style="margin:0;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i
                                                        class="fas fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">เพิ่มการแจ้งเตือน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">หัวข้อ</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">รายละเอียด</label>
                        <textarea name="details" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">วันที่แจ้งเตือน</label>
                        <div class="input-group" id="datetimepicker1" data-td-target-input="nearest"
                            data-td-target-toggle="nearest">
                            <input id="datetimepicker1Input" type="text" name="reminder_date" class="form-control"
                                data-td-target="#datetimepicker1" required>
                            <span class="input-group-text" data-td-target="#datetimepicker1"
                                data-td-toggle="datetimepicker">
                                <i class="fas fa-calendar"></i>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">แก้ไขการแจ้งเตือน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">หัวข้อ</label>
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">รายละเอียด</label>
                        <textarea name="details" id="edit_details" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">วันที่แจ้งเตือน</label>
                        <div class="input-group" id="datetimepickerEdit" data-td-target-input="nearest"
                            data-td-target-toggle="nearest">
                            <input id="datetimepickerEditInput" type="text" name="reminder_date" id="edit_date"
                                class="form-control" data-td-target="#datetimepickerEdit" required>
                            <span class="input-group-text" data-td-target="#datetimepickerEdit"
                                data-td-toggle="datetimepicker">
                                <i class="fas fa-calendar"></i>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header bg-primary text-white">
                <i class="fas fa-bell me-2"></i>
                <strong class="me-auto">แจ้งเตือน</strong>
                <small>เมื่อสักครู่</small>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                ...
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@eonasdan/tempus-dominus@6.7.19/dist/js/tempus-dominus.min.js"></script>

    <script>
        // --- Date Picker Setup ---
        const picker1 = new tempusDominus.TempusDominus(document.getElementById('datetimepicker1'), {
            display: { components: { clock: false } },
            localization: { format: 'yyyy-MM-dd' }
        });

        const pickerEdit = new tempusDominus.TempusDominus(document.getElementById('datetimepickerEdit'), {
            display: { components: { clock: false } },
            localization: { format: 'yyyy-MM-dd' }
        });

        // --- Modal Logic ---
        function openAddModal() {
            var myModal = new bootstrap.Modal(document.getElementById('addModal'));
            myModal.show();
        }

        function openEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_title').value = data.title;
            document.getElementById('edit_details').value = data.details;
            document.getElementById('edit_date').value = data.reminder_date;

            // Update Picker Value
            if (data.reminder_date) {
                const parsedDate = new tempusDominus.DateTime(data.reminder_date);
                pickerEdit.dates.setValue(parsedDate);
            } else {
                pickerEdit.dates.clear();
            }

            var myModal = new bootstrap.Modal(document.getElementById('editModal'));
            myModal.show();
        }

        // --- Notification Logic ---
        function checkReminders() {
            // รับข้อมูลทั้ง JSON และ DB ที่รวมกันแล้วจาก PHP
            const reminders = <?php echo json_encode($all_reminders_for_js); ?>;

            // หาวันที่ปัจจุบัน Format: YYYY-MM-DD
            // หมายเหตุ: ใช้ local time ของเครื่อง Client
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const today = `${year}-${month}-${day}`;

            reminders.forEach(item => {
                // เช็คว่าถึงวันที่เตือนหรือยัง
                // สำหรับ MA Database เราตั้ง reminder_date เป็น 'วันนี้' ไว้แล้วใน PHP ถ้าเงื่อนไข sql เป็นจริง
                if (item.reminder_date === today) {
                    showToast(item.title, item.details);
                }
            });
        }

        function showToast(title, details) {
            // ป้องกันการแจ้งเตือนซ้ำในการโหลดหน้าเดียวกันด้วย Session Storage
            if (!sessionStorage.getItem('notified_' + title)) {
                document.getElementById('toastMessage').innerHTML = "<strong>วันนี้ถึงกำหนด:</strong> " + title + "<br><small>" + details + "</small>";
                var toastEl = document.getElementById('liveToast');
                var toast = new bootstrap.Toast(toastEl);
                toast.show();
                // บันทึกว่าแจ้งแล้ว (ถ้าต้องการให้แจ้งทุกครั้งที่ refresh ให้เอาบรรทัดล่างออก)
                sessionStorage.setItem('notified_' + title, true);
            }
        }

        // เริ่มตรวจสอบเมื่อโหลดหน้าเสร็จ
        window.addEventListener('load', checkReminders);
    </script>

</body>

</html>
// service_project.js
const API_URL = 'service_project.php?api=true';

// -----------------------------------------------------
// Core Functions (Global Scope - Callable from HTML)
// -----------------------------------------------------

// 1. Delete Function (ใช้ร่วมกับ global_delete.js)
function deleteData(id) {
    // เรียกฟังก์ชันกลาง: ส่ง ID, URL API, และฟังก์ชัน Callback เพื่อโหลดข้อมูลใหม่
    confirmDelete(id, API_URL, function() {
        loadSummary(); // โหลดสรุปสถานะใหม่
        loadTable();   // โหลดตารางใหม่
    });
}

// 2. Open Modal Function
function openModal() {
    $('#serviceForm')[0].reset();
    $('#service_id').val('0');
    $('#modalTitle').text('เพิ่มข้อมูลงานบริการใหม่');
    // ตั้งค่า default date ปัจจุบัน
    $('#start_date').val(new Date().toISOString().split('T')[0]);
    $('#serviceModal').addClass('show');
}

// 3. Close Modal Function
function closeModal() {
    $('#serviceModal').removeClass('show');
}

// 4. Edit Data Function
function editData(id) {
    $.get(API_URL, { action: 'fetch_single', id: id }, function(res) {
        if (res.success) {
            const data = res.data;
            $('#service_id').val(data.service_id);
            $('#customers_id').val(data.customers_id);
            $('#project_name').val(data.project_name);
            $('#equipment').val(data.equipment);
            $('#symptom').val(data.symptom);
            $('#action_taken').val(data.action_taken);
            $('#status').val(data.status);
            $('#start_date').val(data.start_date);
            $('#end_date').val(data.end_date);
            $('#modalTitle').text('แก้ไขงานบริการ #' + data.service_id);
            $('#serviceModal').addClass('show');
        }
    }, 'json');
}

// 5. Save Data (Submit Form Handler)
function saveData(e) {
    e.preventDefault();
    const formData = $('#serviceForm').serialize() + '&action=save';
    
    $.post(API_URL, formData, function(res) {
        if (res.success) {
            Swal.fire({ icon: 'success', title: 'บันทึกสำเร็จ', text: res.message, timer: 1500, showConfirmButton: false });
            closeModal();
            loadSummary();
            loadTable();
        } else { 
            Swal.fire('Error', res.message, 'error'); 
        }
    }, 'json').fail(function() { 
        Swal.fire('Error', 'เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error'); 
    });
}

// 6. Filter Table Function
function filterTable() {
    var value = $('#searchInput').val().toLowerCase();
    $("#tableBody tr").filter(function() { 
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) 
    });
}

// -----------------------------------------------------
// Data Loading and Utility Functions
// -----------------------------------------------------

function loadSummary() {
    $.get(API_URL, { action: 'fetch_status_summary' }, function(res) {
        if (res.success) {
            const data = res.data;
            // ตรวจสอบว่า Total ถูกรวมถูกต้องจาก PHP แล้วหรือไม่
            $('#cardTotal .count').text(data.Total); 
            $('#cardOnsite .count').text(data['On-site'] || 0);
            $('#cardRemote .count').text(data['Remote'] || 0);
            $('#cardSub .count').text(data['Subcontractor'] || 0);
        }
    }, 'json');
}

function loadTable() {
    $('#tableBody').html('<tr><td colspan="7" class="loading"><i class="fas fa-spinner fa-spin"></i> กำลังโหลดข้อมูล...</td></tr>');
    $.get(API_URL, { action: 'fetch_all' }, function(res) {
        if (res.success) {
            let html = '';
            if (res.data.length === 0) {
                html = '<tr><td colspan="7" class="loading">ไม่พบข้อมูล</td></tr>';
            } else {
                res.data.forEach(item => {
                    let badgeHtml = '';
                    if (item.status === 'On-site') badgeHtml = '<span class="status-badge badge-onsite"><i class="fas fa-car-side"></i> On-site</span>';
                    else if (item.status === 'Remote') badgeHtml = '<span class="status-badge badge-remote"><i class="fas fa-headset"></i> Remote</span>';
                    else if (item.status === 'Subcontractor') badgeHtml = '<span class="status-badge badge-sub"><i class="fas fa-user-tie"></i> Sub-con</span>';
                    else badgeHtml = `<span class="status-badge badge-unknown">${item.status}</span>`;

                    // ใช้ editData และ deleteData ที่เป็น Global Function
                    html += `
                        <tr>
                            <td>#${item.service_id}</td>
                            <td>${formatDate(item.start_date)}</td>
                            <td><strong>${item.customers_name}</strong><br><small class="text-muted">${item.agency}</small></td>
                            <td><div style="font-weight:500">${item.project_name}</div><small style="color:#666"><i class="fas fa-box"></i> ${item.equipment}</small></td>
                            <td><div style="font-size:0.9rem; color:#d63031; margin-bottom:3px;">${item.symptom || '-'}</div><small style="color:#2ecc71"><i class="fas fa-check"></i> ${item.action_taken || '-'}</small></td>
                            <td>${badgeHtml}</td>
                            <td class="text-center">
                                <button class="btn-icon btn-edit" onclick="editData(${item.service_id})"><i class="fas fa-pencil-alt"></i></button>
                                <button class="btn-icon btn-delete" onclick="deleteData(${item.service_id})"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>`;
                });
            }
            $('#tableBody').html(html);
        }
    }, 'json').fail(function() { 
        $('#tableBody').html('<tr><td colspan="7" class="loading">ไม่สามารถโหลดข้อมูลได้</td></tr>'); 
    });
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    // แปลงเป็น format สั้นๆ (เช่น 11 ธ.ค. 25)
    return date.toLocaleDateString('th-TH', { year: '2-digit', month: 'short', day: 'numeric' });
}

// -----------------------------------------------------
// Initialization and Global Event Handler
// -----------------------------------------------------

// Event Handler สำหรับปิด Modal เมื่อคลิกนอกกล่อง Modal
window.onclick = function(event) { 
    if (event.target == document.getElementById('serviceModal')) {
        closeModal();
    }
}

// Document Ready: เริ่มต้นโหลดข้อมูลเมื่อหน้าเว็บพร้อม
$(document).ready(function() {
    loadSummary();
    loadTable();
});
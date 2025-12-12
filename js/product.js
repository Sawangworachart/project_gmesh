// กำหนด URL ของ API
const API_URL = 'product.php?api=true';

// -----------------------------------------------------
// ฟังก์ชันเหล่านี้ถูกย้ายมาอยู่ Global Scope เพื่อให้ HTML เรียกใช้ได้
// -----------------------------------------------------

// 2. Open Modal
function openModal(mode) { 
    $('#productForm')[0].reset();
    $('#product_id').val('0');
    
    if (mode === 'create') {
        $('#modalTitle').html('<i class="fas fa-box-open"></i> เพิ่มข้อมูลอุปกรณ์ใหม่');
        $('#saveBtn').html('<i class="fas fa-save"></i> บันทึกข้อมูล');
    }
    $('#productModal').addClass('show');
}

function closeModal() { 
    $('#productModal').removeClass('show');
}

// 3. Edit Item
function editItem(id) { 
    $.get(API_URL, { action: 'fetch_single', id: id }, function(res) {
        if (res.success) {
            const d = res.data;
            $('#product_id').val(d.product_id);
            
            // ตั้งค่าลูกค้าก่อน
            $('#customers_id').val(d.customers_id);
            
            $('#device_name').val(d.device_name);
            $('#serial_number').val(d.serial_number);
            
            // ตั้งค่าเบอร์และที่อยู่ 
            $('#phone').val(d.phone);
            $('#address').val(d.address);
            
            $('#repair_details').val(d.repair_details);

            $('#modalTitle').html('<i class="fas fa-edit"></i> แก้ไขข้อมูลอุปกรณ์ (ID: ' + d.product_id + ')');
            $('#saveBtn').html('<i class="fas fa-save"></i> อัปเดตข้อมูล');
            $('#productModal').addClass('show');
        }
    }, 'json');
}

// 5. Delete Item (ต้องเรียกใช้ confirmDelete ที่มาจาก global_delete.js)
function deleteItem(id) { 
    // สมมติว่า confirmDelete(id, API_URL, callback) มีอยู่จริงในไฟล์ global_delete.js
    // หากไม่มีไฟล์นั้น คุณต้องสร้างฟังก์ชันยืนยันการลบขึ้นมาเอง
    if (typeof confirmDelete === 'function') {
        confirmDelete(id, API_URL, function() {
            loadTable(); // เมื่อลบสำเร็จ ให้โหลดตารางใหม่
        });
    } else {
        // หากไม่มี global_delete.js ให้ใช้ Swal2 โดยตรง
        Swal.fire({
            title: 'คุณแน่ใจหรือไม่?',
            text: "คุณต้องการลบข้อมูลอุปกรณ์นี้หรือไม่?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74c3c',
            cancelButtonColor: '#999999',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(API_URL, { action: 'delete', id: id }, function(res) {
                    if (res.success) {
                        Swal.fire('ลบสำเร็จ!', res.message, 'success');
                        loadTable();
                    } else {
                        Swal.fire('ผิดพลาด', res.message, 'error');
                    }
                }, 'json');
            }
        });
    }
}

// 6. Filter Table
function filterTable() { 
    var value = $('#searchInput').val().toLowerCase();
    $("#tableBody tr").filter(function() {
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
    });
}

// 1. Load Data 
function loadTable() {
    $('#tableBody').html('<tr><td colspan="7" class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> กำลังโหลดข้อมูล...</td></tr>');
    
    // นับจำนวนคอลัมน์ที่แสดงจริงสำหรับ responsive (ปกติ 7 คอลัมน์)
    let cols = 7; 
    if ($(window).width() <= 768) { 
         // บนมือถือซ่อนไป 3 คอลัมน์ (1, 4, 5) เหลือ 4 คอลัมน์ + 3 ที่ซ่อนอยู่ (สำหรับ colspan) = 7
         // แต่ถ้านับเฉพาะที่มองเห็น: ลูกค้า, อุปกรณ์, อาการซ่อม, จัดการ = 4 คอลัมน์ (เพื่อความง่ายใช้ 7 ไปก่อน)
         cols = 7; 
    }
    
    $.post(API_URL, { action: 'fetch_all' }, function(res) {
        if (res.success) {
            let html = '';
            if (res.data.length === 0) {
                html = `<tr><td colspan="${cols}" class="loading-spinner">ไม่พบข้อมูล</td></tr>`;
            } else {
                res.data.forEach((item, index) => {
                    // ใช้ cols = 7 เสมอใน td เพื่อให้ครอบคลุมทุกคอลัมน์ ไม่ว่า Responsive จะซ่อนหรือไม่
                    html += `
                        <tr>
                            <td>${item.product_id}</td>
                            <td>
                                <div style="font-weight:600; color:var(--dark)">${item.customers_name || '-'}</div>
                                <small style="color:#888">${item.agency || ''}</small>
                            </td>
                            <td><span class="device-badge">${item.device_name}</span></td>
                            <td><span style="font-family:monospace; color:#555">${item.serial_number || '-'}</span></td>
                            <td>
                                <div><i class="fas fa-phone-alt" style="font-size:0.8rem; color:var(--primary)"></i> ${item.phone || '-'}</div>
                                <div style="font-size:0.85rem; margin-top:3px; color:#777">${item.address || ''}</div>
                            </td>
                            <td>${item.repair_details || '-'}</td>
                            <td class="text-center">
                                <button class="action-btn btn-edit" onclick="editItem(${item.product_id})"><i class="fas fa-pencil-alt"></i></button>
                                <button class="action-btn btn-delete" onclick="deleteItem(${item.product_id})"><i class="fas fa-trash-alt"></i></button>
                            </td>
                        </tr>
                    `;
                });
            }
            $('#tableBody').html(html);
        }
    }, 'json').fail(function() {
         $('#tableBody').html(`<tr><td colspan="${cols}" class="loading-spinner" style="color:red">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`);
    });
}


// -----------------------------------------------------
// ฟังก์ชันที่อยู่ใน Document Ready (รอ HTML โหลดเสร็จ)
// -----------------------------------------------------
$(document).ready(function() {
    // โหลดตารางซ้ำใน ready เพื่อให้แน่ใจว่าทำงานแม้จะเรียกใช้จากภายนอกไม่ได้
    loadTable(); 
    
    // --- Auto-fill Logic ---
    $('#customers_id').change(function() {
        var selected = $(this).find('option:selected');
        var phone = selected.data('phone');
        var address = selected.data('address');
        
        if (phone) $('#phone').val(phone);
        if (address) $('#address').val(address);
    });

    // 4. Save Form (การ Submit Form)
    $('#productForm').submit(function(e) {
        e.preventDefault();
        const formData = $(this).serialize();
        
        $.post(API_URL, formData, function(res) {
            if (res.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: res.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                closeModal();
                loadTable();
            } else {
                Swal.fire('Error', res.message, 'error');
            }
        }, 'json');
    });
    
    // Close Modal on Click Outside
    $(window).click(function(e) {
        if ($(e.target).is('#productModal')) {
            closeModal();
        }
    });
});
// pm_project.js

// ----------------------------------------------------------------------
// [Global Function] สำหรับการลบ (เรียกใช้โดยปุ่มลบใน HTML)
// ----------------------------------------------------------------------
function deleteProject(id) {
    if (!confirm("ยืนยันการลบโครงการนี้?")) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    fetch('pm_project.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert(data.message);
            }
        })
        .catch(err => console.error('Error:', err));
}

// ----------------------------------------------------------------------
// [Global Function] สำหรับปิด Modal
// ----------------------------------------------------------------------
function closeModal() {
    const MODAL = document.getElementById("projectModal");
    if (MODAL) MODAL.classList.remove("show");
}

// ----------------------------------------------------------------------
// [Global Function] สำหรับเปิด Modal เพิ่ม/แก้ไข โครงการ
// ----------------------------------------------------------------------
function openModal(action, id = null) {
    const MODAL = document.getElementById("projectModal");
    const FORM = document.getElementById("projectForm");
    const MODAL_TITLE = document.getElementById("modalTitle");
    const SUBMIT_BUTTON = document.getElementById("submitButton");

    // Reset Form
    FORM.reset();
    document.getElementById("pmprojectIdInput").value = "";

    if (action === 'add') {
        MODAL_TITLE.innerText = "เพิ่มโครงการใหม่";
        SUBMIT_BUTTON.innerHTML = '<i class="fas fa-save"></i> บันทึกข้อมูล';
    } else if (action === 'edit' && id) {
        MODAL_TITLE.innerText = "แก้ไขข้อมูลโครงการ";
        SUBMIT_BUTTON.innerHTML = '<i class="fas fa-save"></i> อัปเดตข้อมูล';

        // ค้นหาข้อมูลจาก Global Variable ที่ PHP ส่งมา
        const project = window.ALL_PROJECTS_DATA.find(p => p.pmproject_id == id);

        if (project) {
            document.getElementById("pmprojectIdInput").value = project.pmproject_id;
            document.getElementById("project_name").value = project.project_name;
            document.getElementById("customers_id").value = project.customers_id;
            document.getElementById("responsible_person").value = project.responsible_person;
            document.getElementById("status").value = project.status;
            document.getElementById("number").value = project.number;
            document.getElementById("contract_period").value = project.contract_period;
            document.getElementById("going_ma").value = project.going_ma;
            document.getElementById("deliver_work_date").value = project.deliver_work_date;
            document.getElementById("end_date").value = project.end_date;
        } else {
            alert("ไม่พบข้อมูลโครงการสำหรับการแก้ไข");
            return;
        }
    }

    MODAL.classList.add("show");
}

// ----------------------------------------------------------------------
// [NEW] MA Management Functions (ส่วนใหม่สำหรับระบบ MA)
// ----------------------------------------------------------------------

function openMAModal(projectId, projectName) {
    const modal = document.getElementById('maModal');
    document.getElementById('maModalTitle').innerText = projectName;
    document.getElementById('current_ma_project_id').value = projectId;
    modal.classList.add('show');

    // โหลดข้อมูลตาราง
    loadMATable(projectId);
}

function closeMAModal() {
    document.getElementById('maModal').classList.remove('show');
}

function loadMATable(projectId) {
    const tbody = document.getElementById('maTableBody');
    tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;">กำลังโหลด...</td></tr>';

    const formData = new FormData();
    formData.append('action', 'get_ma');
    formData.append('pmproject_id', projectId);

    fetch('pm_project.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            tbody.innerHTML = '';
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; color:#999;">ยังไม่มีกำหนดการ MA</td></tr>';
                return;
            }

            // เรียงวันที่ล่าสุดอยู่ล่าง เพื่อให้ง่ายต่อการดูไทม์ไลน์ หรือแล้วแต่ชอบ
            // data.sort((a, b) => new Date(a.ma_date) - new Date(b.ma_date));

            data.forEach(item => {
                const dateObj = new Date(item.ma_date);
                const dateStr = dateObj.toLocaleDateString('th-TH', { year: 'numeric', month: 'long', day: 'numeric' });

                const tr = document.createElement('tr');
                tr.innerHTML = `
                <td>${dateStr}</td>
                <td>${item.note || '-'}</td>
                <td style="text-align:center;">
                    <button onclick="deleteMA(${item.ma_id})" style="background:none; border:none; color:#e74c3c; cursor:pointer;" title="ลบ">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            `;
                tbody.appendChild(tr);
            });

            // อัปเดตวันอ้างอิงในช่องคำนวณให้เป็นวันล่าสุดที่มีอยู่ (Optional)
            if (data.length > 0) {
                const lastDate = data[data.length - 1].ma_date;
                document.getElementById('calc_base_date').value = lastDate;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; color:red;">เกิดข้อผิดพลาดในการโหลด</td></tr>';
        });
}

function calculateAndAddMA() {
    const baseDateVal = document.getElementById('calc_base_date').value;
    const interval = parseInt(document.getElementById('calc_interval').value);
    const projectId = document.getElementById('current_ma_project_id').value;

    if (!baseDateVal || !interval) {
        alert('กรุณากรอกวันที่และระบุระยะห่าง (เดือน)');
        return;
    }

    // คำนวณวันที่ (Base Date + Interval Months)
    const date = new Date(baseDateVal);
    date.setMonth(date.getMonth() + interval);

    // แปลงกลับเป็น String YYYY-MM-DD
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const newDateStr = `${year}-${month}-${day}`;

    // ส่ง Ajax ไปบันทึก
    const formData = new FormData();
    formData.append('action', 'add_ma');
    formData.append('pmproject_id', projectId);
    formData.append('ma_date', newDateStr);
    formData.append('note', `รอบ ${interval} เดือน`);

    fetch('pm_project.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                loadMATable(projectId); // โหลดตารางใหม่
            } else {
                alert('บันทึกไม่สำเร็จ: ' + res.message);
            }
        });
}

function deleteMA(maId) {
    if (!confirm('ยืนยันการลบกำหนดการนี้?')) return;

    const formData = new FormData();
    formData.append('action', 'delete_ma');
    formData.append('ma_id', maId);
    const projectId = document.getElementById('current_ma_project_id').value;

    fetch('pm_project.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
            if (res.success) loadMATable(projectId);
            else alert('ลบไม่สำเร็จ: ' + res.message);
        });
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function () {
    const projectModal = document.getElementById("projectModal");
    const maModal = document.getElementById("maModal");

    window.onclick = function (event) {
        if (event.target == projectModal) closeModal();
        if (event.target == maModal) closeMAModal();
    }
});
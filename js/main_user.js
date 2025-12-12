/* js/main_user.js */

// ฟังก์ชันค้นหาข้อมูลในตาราง (Client-side)
function searchTable(tableId, inputId) {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById(inputId);
    filter = input.value.toUpperCase();
    table = document.getElementById(tableId);
    tr = table.getElementsByTagName("tr");

    // วนลูปทุกแถว (เริ่มที่ index 1 เพื่อข้ามหัวตาราง)
    for (i = 1; i < tr.length; i++) {
        // ดึงข้อความจากทุกคอลัมน์ในแถวนั้นมาต่อกัน
        var rowContent = tr[i].textContent || tr[i].innerText;
        
        if (rowContent.toUpperCase().indexOf(filter) > -1) {
            tr[i].style.display = "";
        } else {
            tr[i].style.display = "none";
        }
    }
}

// ฟังก์ชัน Toggle เมนู Project ใน Sidebar
function toggleProject() {
    var submenu = document.getElementById("projectSubmenu");
    var parent = submenu.parentElement;
    
    if (submenu.classList.contains("show")) {
        submenu.classList.remove("show");
        parent.classList.remove("active"); // หมุนลูกศรกลับ
    } else {
        submenu.classList.add("show");
        parent.classList.add("active"); // หมุนลูกศรลง
    }
}
/* js/main_user.js */

document.addEventListener("DOMContentLoaded", function() {
    
    // --- 1. ฟังก์ชันค้นหาข้อมูลในตาราง ---
    window.searchTable = function(tableId, inputId) {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById(inputId);
        if(!input) return; // ป้องกัน error ถ้าไม่มี input
        
        filter = input.value.toUpperCase();
        table = document.getElementById(tableId);
        if(!table) return;

        tr = table.getElementsByTagName("tr");
        for (i = 1; i < tr.length; i++) {
            var rowContent = tr[i].textContent || tr[i].innerText;
            if (rowContent.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    };

    // --- 2. ฟังก์ชัน Toggle เมนู Project ---
    window.toggleProject = function() {
        var submenu = document.getElementById("projectSubmenu");
        var parent = submenu.parentElement; // li.dropdown
        
        if (submenu.classList.contains("show")) {
            submenu.classList.remove("show");
            if(parent) parent.classList.remove("active");
        } else {
            submenu.classList.add("show");
            if(parent) parent.classList.add("active");
        }
    };

    // --- 3. ฟังก์ชันปิด Sidebar (กากบาท) ---
    const closeBtn = document.getElementById('closeSidebarBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');

    if (closeBtn && sidebar) {
        closeBtn.addEventListener('click', function() {
            // สลับ class 'collapsed' เพื่อซ่อนเมนู
            sidebar.classList.toggle('collapsed');
            
            // ขยายหน้าจอ Main Content
            if(mainContent) {
                mainContent.classList.toggle('expanded');
            }
        });
    }
});
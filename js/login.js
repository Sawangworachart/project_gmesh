/**
 * ฟังก์ชันสำหรับแสดง SweetAlert2 เมื่อเกิดข้อผิดพลาด
 * @param {string} message ข้อความแสดงข้อผิดพลาด
 */
function showErrorAlert(message) {
    Swal.fire({
        icon: 'error',
        title: 'เข้าสู่ระบบไม่สำเร็จ',
        text: message,
        confirmButtonColor: '#0A1931', // สีเดียวกับ --color-primary ใหม่
        confirmButtonText: 'ตกลง'
    });
}
// dashboard.js

document.addEventListener('DOMContentLoaded', function() {
    // เข้าถึง Global Variables ที่ถูกกำหนดโดย PHP ใน dashboard.php
    const pmLabels = window.pmLabels || [];
    const pmData = window.pmData || [];
    
    const serviceLabels = window.serviceLabels || [];
    const serviceData = window.serviceData || [];

    // --- 1. PM Status Chart (Doughnut) ---
    const ctxPm = document.getElementById('pmStatusChart').getContext('2d');
    new Chart(ctxPm, {
        type: 'doughnut',
        data: {
            labels: pmLabels,
            datasets: [{
                label: 'จำนวนโครงการ',
                data: pmData,
                backgroundColor: [
                    '#2ecc71', // Completed
                    '#3498db', // In Progress
                    '#f1c40f', // Pending
                    '#95a5a6'  // Others
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // **สำคัญ: เพื่อให้ Chart ปรับขนาดตามความสูงของ container**
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
            },
            layout: { padding: 10 }
        }
    });

    // --- 2. Service Status Chart (Bar) ---
    const ctxService = document.getElementById('serviceStatusChart').getContext('2d');
    new Chart(ctxService, {
        type: 'bar',
        data: {
            labels: serviceLabels,
            datasets: [{
                label: 'จำนวนงาน',
                data: serviceData,
                backgroundColor: '#5599ff',
                borderRadius: 6,
                barThickness: 40
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // **สำคัญ: เพื่อให้ Chart ปรับขนาดตามความสูงของ container**
            scales: {
                y: { 
                    beginAtZero: true, 
                    grid: { borderDash: [2, 4], color: '#f0f0f0' },
                    ticks: { stepSize: 1 }
                },
                x: {
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
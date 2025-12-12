<?php
session_start();
require_once 'db.php';

// ตัวแปรสำหรับเก็บ Error เพื่อส่งไปแสดงผลด้วย SweetAlert
$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- ส่วน Logic PHP เหมือนเดิม 100% ---
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT id, username, password, role, status FROM user WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        $is_password_correct = false;

        if (password_verify($password, $row['password'])) {
            $is_password_correct = true;
        } elseif ($password === $row['password']) {
            $is_password_correct = true;
        }

        if ($is_password_correct) {
            if ($row['status'] == 1) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['user_role'] = $row['role'];

                if ($row['role'] == 'admin') {
                    header("Location: dashboard.php");
                } else {
                    header("Location: user_dashboard.php");
                }
                exit();

            } else {
                $error_msg = "บัญชีของคุณถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ";
            }
        } else {
            $error_msg = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error_msg = "ไม่พบชื่อผู้ใช้งานนี้ในระบบ";
    }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | System Login</title>
    <link rel="icon" type="image/png" href="images/Logotitle.png">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
            --primary-glow: #008DDA;
            --secondary-glow: #7b2cbf;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Kanit', sans-serif;
            background-color: #0f172a;
            /* พื้นหลังสีเข้มทึบ */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: white;
            overflow: hidden;
            position: relative;
        }

        /* --- Background Glow Orbs (ลูกแก้วเรืองแสงด้านหลังเพื่อให้กระจกชัดขึ้น) --- */
        .background-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            z-index: 0;
            opacity: 0.6;
            animation: floatOrb 10s infinite alternate;
        }

        .orb-1 {
            width: 300px;
            height: 300px;
            background: var(--primary-glow);
            top: 10%;
            left: 20%;
        }

        .orb-2 {
            width: 250px;
            height: 250px;
            background: var(--secondary-glow);
            bottom: 10%;
            right: 20%;
            animation-delay: -5s;
        }

        @keyframes floatOrb {
            0% {
                transform: translate(0, 0);
            }

            100% {
                transform: translate(30px, 50px);
            }
        }

        /* --- Glass Card Style --- */
        .login-card {
            position: relative;
            z-index: 10;
            width: 90%;
            max-width: 420px;
            padding: 50px 40px;

            /* Glassmorphism Core */
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            /* ความเบลอของกระจก */
            -webkit-backdrop-filter: blur(20px);

            /* Borders: เน้นขอบบนและซ้ายเพื่อให้ดูมีแสงตกกระทบ (Light source) */
            border-radius: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.4);
            border-left: 1px solid rgba(255, 255, 255, 0.4);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);

            box-shadow: var(--glass-shadow);
            overflow: hidden;
            /* เพื่อตัดแสงเงาสะท้อนที่เกินขอบ */
        }

        /* Reflection Effect (แสงพาดผ่านกระจก) */
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -50%;
            width: 100%;
            height: 100%;
            background: linear-gradient(to right,
                    transparent,
                    rgba(255, 255, 255, 0.1),
                    transparent);
            transform: skewX(-25deg);
            pointer-events: none;
            /* เพื่อให้คลิกทะลุแสงเงาได้ */
            animation: shine 8s infinite;
        }

        @keyframes shine {
            0% {
                left: -100%;
                opacity: 0;
            }

            20% {
                opacity: 1;
            }

            50%,
            100% {
                left: 200%;
                opacity: 0;
            }
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .login-logo {
            max-width: 180px;
            height: auto;
            margin-bottom: 15px;
            filter: drop-shadow(0 0 10px rgba(255, 255, 255, 0.3));
            /* ทำให้โลโก้ดูเรืองแสงนิดๆ */
        }

        /* --- Input Styles --- */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .input-field {
            width: 100%;
            padding: 15px 15px 15px 50px;
            background: rgba(0, 0, 0, 0.2);
            /* พื้นหลัง Input สีดำจางๆ */
            border: none;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
            /* เส้นขอบล่าง */
            border-radius: 8px 8px 0 0;

            color: white;
            font-size: 1rem;
            font-family: 'Kanit', sans-serif;
            transition: all 0.3s ease;
            outline: none;
        }

        .input-field::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .input-field:focus {
            background: rgba(0, 0, 0, 0.4);
            border-bottom-color: #008DDA;
            box-shadow: 0 5px 15px rgba(0, 141, 218, 0.1);
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.6);
            transition: 0.3s;
            font-size: 1.1rem;
        }

        .input-field:focus+.input-icon {
            color: #008DDA;
            text-shadow: 0 0 8px rgba(0, 141, 218, 0.6);
        }

        /* --- Checkbox & Links --- */
        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .custom-checkbox {
            display: flex;
            align-items: center;
            cursor: pointer;
        }

        .custom-checkbox input {
            margin-right: 8px;
            accent-color: #008DDA;
            width: 16px;
            height: 16px;
        }

        /* --- Button --- */
        .login-button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #008DDA 0%, #005f9e 100%);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            /* ปุ่มมนแบบแคปซูล */
            color: white;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 141, 218, 0.3);
            position: relative;
            overflow: hidden;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 141, 218, 0.5);
            background: linear-gradient(135deg, #009ceb 0%, #0070ba 100%);
        }

        .login-button:active {
            transform: scale(0.98);
        }

        /* --- Footer --- */
        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.6);
        }
    </style>
</head>

<body>

    <div class="background-orb orb-1"></div>
    <div class="background-orb orb-2"></div>

    <div class="login-card">
        <div class="login-header">
            <img src="images/Logo.png" alt="GMesH Logo" class="login-logo">
        </div>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">

            <div class="form-group">
                <input type="text" id="username" name="username" class="input-field" placeholder="ชื่อผู้ใช้งาน"
                    required autocomplete="off">
                <i class="fas fa-user input-icon"></i>
            </div>

            <div class="form-group">
                <input type="password" id="password" name="password" class="input-field" placeholder="รหัสผ่าน"
                    required>
                <i class="fas fa-lock input-icon"></i>
            </div>

            <div class="options-row">
                <label class="custom-checkbox">
                    <input type="checkbox" id="remember">
                    <span>จำรหัสผ่าน</span>
                </label>
            </div>
            <button type="submit" class="login-button">เข้าสู่ระบบ</button>
        </form>
    </div>
    <script>
        <?php if (!empty($error_msg)): ?>
            Swal.fire({
                icon: 'error',
                title: 'เข้าสู่ระบบไม่สำเร็จ',
                text: '<?php echo $error_msg; ?>',
                background: '#0f172a', /* สีพื้นหลัง SweetAlert ให้เข้ากับธีม */
                color: '#fff',
                confirmButtonColor: '#008DDA',
                confirmButtonText: 'ตกลง',
                backdrop: `rgba(0,0,0,0.6)`
            });
        <?php endif; ?>
    </script>

</body>

</html>
<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
$permissions = [];

if ($role === 'admin') {
    $permissions = [
        "เพิ่ม/แก้ไข/ลบหมวดหมู่",
        "เพิ่ม/แก้ไข/ลบหัวข้อ",
        "จัดการข้อมูลระบบทั้งหมด"
    ];
} elseif ($role === 'user') {
    $permissions = [
        "สมัครเข้าแข่งขัน",
        "ดูคะแนนและหมวดหมู่"
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ยินดีต้อนรับ</title>
<meta http-equiv="refresh" content="3;url=index.php">
<style>
    @import url('https://fonts.googleapis.com/css2?family=Sarabun&display=swap');
    body {
        font-family: 'Sarabun', sans-serif;
        background: linear-gradient(135deg, #d4f1f4, #fef9ef);
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }
    .welcome-box {
        background: white;
        padding: 40px;
        border-radius: 14px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        text-align: center;
        max-width: 400px;
        animation: fadeIn 1s ease;
    }
    h1 {
        color: #3a7bd5;
        margin-bottom: 15px;
    }
    .role {
        font-size: 18px;
        color: #444;
        margin-bottom: 20px;
    }
    ul {
        list-style: none;
        padding: 0;
        text-align: left;
    }
    li {
        background: #e6f7ff;
        margin: 6px 0;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 15px;
    }
    .countdown {
        margin-top: 20px;
        font-weight: bold;
        color: #ff5722;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
</head>
<body>
    <div class="welcome-box">
        <h1>ยินดีต้อนรับ <?= htmlspecialchars($_SESSION['username']) ?></h1>
        <div class="role">บทบาท: <strong><?= htmlspecialchars($role) ?></strong></div>
        <h3>สิทธิ์ที่คุณสามารถทำได้:</h3>
        <ul>
            <?php foreach ($permissions as $p): ?>
                <li><?= htmlspecialchars($p) ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="countdown">กำลังเข้าสู่ระบบใน <span id="sec">3</span> วินาที...</div>
    </div>

<script>
    let sec = 3;
    const timer = setInterval(() => {
        sec--;
        document.getElementById('sec').textContent = sec;
        if (sec <= 0) clearInterval(timer);
    }, 1000);
</script>
</body>
</html>

<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <title>Dashboard</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Prompt&display=swap');

    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Prompt', sans-serif;
      background: linear-gradient(135deg, #a6c0fe 0%, #f68084 100%);
      height: 100vh;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow: hidden;
      color: #333;
    }

    .box {
      background: #fff;
      padding: 30px 40px;
      max-width: 450px;
      width: 90%;
      border-radius: 15px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.15);
      text-align: center;
      opacity: 0;
      transform: translateY(30px);
      animation: fadeInUp 0.6s forwards ease-out;
      position: relative;
    }

    @keyframes fadeInUp {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    h2 {
      color: #007acc;
      margin-bottom: 15px;
      font-weight: 700;
      font-size: 2rem;
    }

    p {
      font-size: 1.1rem;
      margin: 12px 0;
    }

    strong {
      color: #2c3e50;
    }

    a {
      display: inline-block;
      margin: 15px 10px 0;
      padding: 10px 20px;
      background: #007acc;
      color: #fff;
      border-radius: 30px;
      text-decoration: none;
      font-weight: 600;
      box-shadow: 0 4px 12px rgba(0,122,204,0.3);
      transition: background-color 0.3s ease, transform 0.2s ease;
      cursor: pointer;
    }

    a:hover {
      background-color: #005fa3;
      transform: translateY(-2px);
    }

    #toggleRoleBtn {
      background: #f39c12;
      margin-top: 20px;
      border: none;
      padding: 10px 20px;
      border-radius: 30px;
      font-weight: 600;
      box-shadow: 0 4px 12px rgba(243, 156, 18, 0.3);
      cursor: pointer;
      transition: background-color 0.3s ease, transform 0.2s ease;
      color: #fff;
    }

    #toggleRoleBtn:hover {
      background-color: #d48806;
      transform: translateY(-2px);
    }

    #roleDetails {
      margin-top: 15px;
      padding: 15px;
      background: #e8f0fe;
      border-radius: 10px;
      color: #34495e;
      font-size: 0.95rem;
      display: none;
      text-align: left;
      box-shadow: inset 0 0 10px rgba(0,0,0,0.05);
      user-select: none;
    }
  </style>
</head>
<body>
  <div class="box">
    <h2>ยินดีต้อนรับคุณ <?= htmlspecialchars($_SESSION['username']) ?></h2>
    <p>สิทธิ์: <strong><?= htmlspecialchars($_SESSION['role']) ?></strong></p>

    <?php if ($_SESSION['role'] === 'admin'): ?>
      <p><a href="admin_panel.php">👉 เข้าสู่ระบบผู้ดูแล</a></p>
    <?php else: ?>
      <p>คุณเข้าสู่ระบบในฐานะผู้ใช้ทั่วไป</p>
    <?php endif; ?>

    <button id="toggleRoleBtn" type="button">แสดง รายละเอียดสิทธิ์</button>
    <div id="roleDetails" aria-hidden="true">
      <?php if ($_SESSION['role'] === 'admin'): ?>
        <ul>
          <li>สามารถจัดการผู้ใช้ทั้งหมด</li>
          <li>แก้ไขข้อมูลระบบ</li>
          <li>ดูรายงานสถิติ</li>
          <li>เข้าถึงส่วนแอดมินเท่านั้น</li>
        </ul>
      <?php else: ?>
        <ul>
          <li>สามารถเข้าถึงเนื้อหาผู้ใช้ทั่วไป</li>
          <li>แก้ไขโปรไฟล์ตัวเองได้</li>
          <li>ส่งคำถามหรือข้อเสนอแนะ</li>
        </ul>
      <?php endif; ?>
    </div>

    <p><a href="logout.php">ออกจากระบบ</a></p>
  </div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('toggleRoleBtn');
    const roleDetails = document.getElementById('roleDetails');

    toggleBtn.addEventListener('click', () => {
      if (roleDetails.style.display === 'block') {
        roleDetails.style.display = 'none';
        roleDetails.setAttribute('aria-hidden', 'true');
        toggleBtn.textContent = 'แสดง รายละเอียดสิทธิ์';
      } else {
        roleDetails.style.display = 'block';
        roleDetails.setAttribute('aria-hidden', 'false');
        toggleBtn.textContent = 'ซ่อน รายละเอียดสิทธิ์';
      }
    });

    // redirect ไป index.php หลัง 3 วินาที
    setTimeout(() => {
      window.location.href = 'index.php';
    }, 3000);
  });
</script>
</body>
</html>

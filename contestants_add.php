<?php
require_once 'session_check.php';
require_once 'connectDB.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $school = trim($_POST['school']);
    $contact = trim($_POST['contact']);

    if ($name === '') {
        $error = 'กรุณากรอกชื่อผู้เข้าแข่งขัน';
    } else {
        $stmt = $conn->prepare("INSERT INTO contestants (name, school, contact) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $school, $contact);
        if ($stmt->execute()) {
            header('Location: contestants_list.php');
            exit;
        } else {
            $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8" />
<title>เพิ่มผู้เข้าแข่งขัน</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet" />
<style>
  body {
    font-family: 'Sarabun', sans-serif;
    background: linear-gradient(135deg, #e6f0ff, #fff9f4);
    margin: 0; padding: 20px;
  }
  .container {
    max-width: 500px;
    margin: auto;
    background: #fff;
    padding: 30px 35px;
    border-radius: 14px;
    box-shadow: 0 12px 30px rgba(0,86,179,0.15);
  }
  h1 {
    color: #115293;
    text-align: center;
    margin-bottom: 25px;
  }
  label {
    font-weight: 600;
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
  }
  input[type="text"] {
    width: 100%;
    padding: 10px 14px;
    border: 1.8px solid #a9c9ff;
    border-radius: 8px;
    font-size: 16px;
    margin-bottom: 18px;
    transition: border-color 0.3s ease;
  }
  input[type="text"]:focus {
    border-color: #115293;
    outline: none;
  }
  .error-message {
    color: #e74c3c;
    margin-bottom: 18px;
    font-weight: 600;
    text-align: center;
  }
  button {
    width: 100%;
    background: #6da9e4;
    color: white;
    border: none;
    padding: 14px 0;
    font-size: 18px;
    font-weight: 700;
    border-radius: 10px;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }
  button:hover {
    background: #115293;
  }
  a.back-link {
    display: inline-block;
    margin-top: 20px;
    color: #115293;
    font-weight: 600;
    text-decoration: none;
    transition: color 0.3s ease;
  }
  a.back-link:hover {
    text-decoration: underline;
  }
</style>
</head>
<body>

<div class="container">
  <h1>เพิ่มผู้เข้าแข่งขัน</h1>

  <?php if ($error): ?>
  <div class="error-message"><?=htmlspecialchars($error)?></div>
  <?php endif; ?>

  <form method="post" autocomplete="off">
    <label for="name">ชื่อผู้เข้าแข่งขัน *</label>
    <input type="text" id="name" name="name" required>

    <label for="school">โรงเรียน</label>
    <input type="text" id="school" name="school">

    <label for="contact">เบอร์ติดต่อ</label>
    <input type="text" id="contact" name="contact">

    <button type="submit">บันทึกข้อมูล</button>
  </form>

  <a href="contestants_list.php" class="back-link">&larr; กลับไปหน้ารายชื่อผู้เข้าแข่งขัน</a>
</div>

</body>
</html>

<?php
require_once 'connectDB.php';
$error = '';
if ($_SERVER['REQUEST_METHOD']=='POST') {
  $u = $_POST['username'];
  $p = $_POST['password'];
  // ตรวจ password policy (ไม่มีสัญลักษณ์พิเศษ)
  if (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9]).{8,}$/', $p)) {
    $error = 'รหัสผ่านต้องมีอย่างน้อย 8 ตัว ตัวพิมพ์ใหญ่ ตัวพิมพ์เล็ก และตัวเลข';
  } else {
    $h = password_hash($p, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users(username,password) VALUES(?,?)");
    $stmt->bind_param('ss',$u,$h);
    if ($stmt->execute()) header('Location: login.php');
    else $error = 'ชื่อผู้ใช้ซ้ำหรือเกิดข้อผิดพลาด';
  }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8" />
<title>Register</title>
<style>
  body {
    font-family: 'Sarabun', sans-serif, Arial, sans-serif;
    background: #f0f4f8;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
  }
  form {
    background: white;
    padding: 30px 40px;
    border-radius: 10px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    width: 360px;
    text-align: center;
    transition: transform 0.3s ease;
  }
  form:hover {
    transform: translateX(8px) scale(1.03);
  }
  h2 {
    margin-bottom: 25px;
    color: #34495e;
    transition: transform 0.3s ease;
    cursor: default;
  }
  h2:hover {
    transform: translateX(5px) scale(1.05);
  }
  .form-group {
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.3s ease;
    cursor: pointer;
  }
  .form-group:hover {
    transform: translateX(5px) scale(1.02);
  }
  label {
    width: 100px;
    font-weight: 600;
    color: #34495e;
    text-align: right;
    margin-right: 12px;
    user-select: none;
  }
  input[type="text"], input[type="password"] {
    flex: 1;
    padding: 10px 12px;
    border: 1.5px solid #ccc;
    border-radius: 6px;
    font-size: 16px;
    transition: border-color 0.3s ease, transform 0.3s ease;
  }
  input[type="text"]:focus, input[type="password"]:focus {
    border-color: #5dade2;
    outline: none;
    transform: scale(1.05);
  }
  input[type="text"]:hover, input[type="password"]:hover {
    transform: translateX(5px) scale(1.03);
  }
  input[type="submit"] {
    width: 100%;
    background-color: #5dade2;
    color: white;
    padding: 12px;
    border: none;
    border-radius: 6px;
    font-size: 18px;
    cursor: pointer;
    transition: background-color 0.3s ease, transform 0.3s ease;
    font-weight: 600;
  }
  input[type="submit"]:hover {
    background-color: #3498db;
    transform: translateX(5px) scale(1.05);
  }
  .error-message {
    color: #e74c3c;
    margin-bottom: 15px;
    font-weight: 600;
  }
  .password-help {
    font-size: 13px;
    color: #7f8c8d;
    margin-top: -10px;
    margin-bottom: 20px;
    text-align: center;
  }
  .password-help ul {
    margin: 5px 0 0 20px;
    padding: 0;
    display: inline-block;
    text-align: left;
  }
  .password-help li {
    margin-bottom: 6px;
    cursor: pointer;
    transition: color 0.3s ease, transform 0.3s ease;
    display: inline-block;
  }
  .password-help li:hover {
    color: #2c3e50;
    transform: translateX(5px) scale(1.1);
  }
  .valid {
    color: green;
  }
  .invalid {
    color: #e74c3c;
  }
  /* ปุ่มกลับ */
  .back-login {
    margin-top: 20px;
    display: inline-block;
    text-decoration: none;
    color: #5dade2;
    font-weight: 600;
    border: 2px solid #5dade2;
    padding: 8px 18px;
    border-radius: 6px;
    transition: background-color 0.3s ease, color 0.3s ease, transform 0.3s ease;
  }
  .back-login:hover {
    background-color: #3498db;
    color: white;
    transform: translateX(5px) scale(1.05);
  }
</style>
</head>
<body>

<form method="post" id="registerForm" novalidate>
  <h2>สมัครสมาชิก</h2>
  <?php if($error): ?>
    <p class="error-message"><?=htmlspecialchars($error)?></p>
  <?php endif; ?>

  <div class="form-group">
    <label for="username">Username:</label>
    <input type="text" id="username" name="username" required>
  </div>

  <div class="form-group">
    <label for="password">Password:</label>
    <input type="password" id="password" name="password" required>
  </div>

  <div class="password-help" id="passwordHelp">
    รหัสผ่านต้องมีอย่างน้อย:
    <ul>
      <li id="length" class="invalid">8 ตัวอักษรขึ้นไป</li>
      <li id="uppercase" class="invalid">ตัวพิมพ์ใหญ่ (A-Z)</li>
      <li id="lowercase" class="invalid">ตัวพิมพ์เล็ก (a-z)</li>
      <li id="number" class="invalid">ตัวเลข (0-9)</li>
    </ul>
  </div>

  <input type="submit" value="สมัครสมาชิก">

  <a href="login.php" class="back-login">มีบัญชีแล้ว? เข้าสู่ระบบ</a>
</form>

<script>
  const passwordInput = document.getElementById('password');
  const lengthReq = document.getElementById('length');
  const uppercaseReq = document.getElementById('uppercase');
  const lowercaseReq = document.getElementById('lowercase');
  const numberReq = document.getElementById('number');
  const form = document.getElementById('registerForm');

  passwordInput.addEventListener('input', () => {
    const val = passwordInput.value;

    if (val.length >= 8) lengthReq.classList.replace('invalid', 'valid');
    else lengthReq.classList.replace('valid', 'invalid');

    if (/[A-Z]/.test(val)) uppercaseReq.classList.replace('invalid', 'valid');
    else uppercaseReq.classList.replace('valid', 'invalid');

    if (/[a-z]/.test(val)) lowercaseReq.classList.replace('invalid', 'valid');
    else lowercaseReq.classList.replace('valid', 'invalid');

    if (/\d/.test(val)) numberReq.classList.replace('invalid', 'valid');
    else numberReq.classList.replace('valid', 'invalid');
  });

  form.addEventListener('submit', (e) => {
    const val = passwordInput.value;
    const regex = /^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).{8,}$/;
    if (!regex.test(val)) {
      e.preventDefault();
      alert('รหัสผ่านไม่ตรงตามเงื่อนไข กรุณาตรวจสอบและลองใหม่อีกครั้ง');
      passwordInput.focus();
    }
  });
</script>

</body>
</html>

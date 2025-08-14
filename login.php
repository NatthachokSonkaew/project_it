<?php
session_start();
require_once 'connectDB.php';

$error = '';

// ถ้า login แล้ว ให้ redirect ไป index.php
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่านให้ครบ';
    } else {
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
            $stmt->bind_result($id, $hashed_password, $role);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                $_SESSION['user_id'] = $id;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $role;

                // สิทธิ์ของแต่ละ Role
                $permissions = [
                    'admin' => ['จัดการผู้ใช้', 'จัดการข้อมูลทั้งหมด'],
                    'judge' => ['ให้คะแนนผู้เข้าแข่งขัน'],
                    'member' => ['ดูข้อมูลการแข่งขัน', 'สมัครแข่งขัน']
                ];
                $perm_list = isset($permissions[$role]) ? $permissions[$role] : ['ไม่มีสิทธิ์ที่ระบุ'];

                // แสดงหน้าต้อนรับ
                echo "
                <html>
                <head>
                    <meta charset='UTF-8'>
                    <title>เข้าสู่ระบบสำเร็จ</title>
                    <meta http-equiv='refresh' content='3;url=index.php'>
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
                            background: #fff;
                            padding: 35px 30px;
                            border-radius: 14px;
                            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
                            max-width: 420px;
                            width: 100%;
                            text-align: center;
                            animation: fadeIn 0.6s ease-in-out;
                        }
                        h2 {
                            color: #3a7bd5;
                            margin-bottom: 10px;
                        }
                        .role {
                            font-size: 16px;
                            color: #555;
                            margin-bottom: 20px;
                        }
                        ul {
                            list-style: none;
                            padding: 0;
                            margin: 0;
                            text-align: left;
                        }
                        li {
                            background: #e6f7ff;
                            margin: 5px 0;
                            padding: 8px 12px;
                            border-radius: 8px;
                            font-size: 14px;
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
                    <div class='welcome-box'>
                        <h2>ยินดีต้อนรับ, {$username}</h2>
                        <div class='role'><strong>Role:</strong> {$role}</div>
                        <h3>สิทธิ์ที่คุณมี:</h3>
                        <ul>";
                foreach ($perm_list as $p) {
                    echo "<li>" . htmlspecialchars($p) . "</li>";
                }
                echo "      </ul>
                        <div class='countdown'>กำลังไปยังหน้าหลักใน <span id='sec'>3</span> วินาที...</div>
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
                ";
                exit;
            } else {
                $error = 'รหัสผ่านไม่ถูกต้อง';
            }
        } else {
            $error = 'ไม่พบบัญชีผู้ใช้นี้';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8" />
<title>เข้าสู่ระบบ</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Sarabun&display=swap');
  body {
    font-family: 'Sarabun', sans-serif;
    background: linear-gradient(135deg, #e6f0ff 0%, #fff9f4 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
  }
  .login-box {
    background: #fff;
    padding: 40px 35px;
    border-radius: 14px;
    box-shadow: 0 12px 30px rgba(0, 86, 179, 0.15);
    width: 100%;
    max-width: 400px;
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
  }
  .login-box:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0, 86, 179, 0.3);
  }
  h2 {
    color: #115293;
    margin-bottom: 28px;
    font-weight: 700;
    font-size: 28px;
  }
  .message.error {
    color: #c53030;
    background-color: #fdecea;
    border-radius: 8px;
    padding: 12px 15px;
    margin-bottom: 18px;
    font-weight: 600;
  }
  form {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }
  input[type="text"],
  input[type="password"] {
    font-size: 16px;
    padding: 14px 18px;
    border: 2px solid #a9c9ff;
    border-radius: 10px;
    transition: border-color 0.3s ease;
    outline: none;
  }
  input[type="text"]:focus,
  input[type="password"]:focus {
    border-color: #115293;
    box-shadow: 0 0 8px #8bb7ffaa;
  }
  input[type="submit"] {
    background: #6da9e4;
    color: white;
    border: none;
    padding: 14px 0;
    font-weight: 700;
    font-size: 16px;
    border-radius: 10px;
    cursor: pointer;
    transition: background-color 0.3s ease, transform 0.2s ease;
    box-shadow: 0 4px 12px #5690d9aa;
  }
  input[type="submit"]:hover {
    background: #115293;
    transform: translateY(-3px);
  }
  label.show-pass {
    font-size: 14px;
    color: #115293cc;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
  }
  p {
    margin-top: 22px;
    font-size: 14px;
    color: #115293cc;
  }
  p a {
    color: #3a70cc;
    font-weight: 600;
    text-decoration: none;
  }
</style>
</head>
<body>
  <div class="login-box">
    <h2>เข้าสู่ระบบ</h2>
    <?php if ($error): ?>
      <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
      <input type="text" name="username" placeholder="ชื่อผู้ใช้" required 
             value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
      <input type="password" id="password" name="password" placeholder="รหัสผ่าน" required>
      <label class="show-pass">
        <input type="checkbox" id="togglePassword"> แสดงรหัสผ่าน
      </label>
      <input type="submit" value="เข้าสู่ระบบ">
    </form>
    <p>ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a></p>
  </div>
<script>
  document.querySelector('#togglePassword').addEventListener('change', function () {
    const pass = document.querySelector('#password');
    pass.type = this.checked ? 'text' : 'password';
  });
</script>
</body>
</html>

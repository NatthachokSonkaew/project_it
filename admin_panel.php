<?php
session_start();
require_once 'connectDB.php';

// ตรวจสอบ login และสิทธิ์ admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    echo "Access denied.";
    exit;
}

$error = '';
$success = '';

// ฟังก์ชัน sanitize input
function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// เพิ่มผู้ใช้ใหม่
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    $role = in_array($_POST['role'], ['user', 'admin']) ? $_POST['role'] : 'user';

    if ($username == '' || $password == '') {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        // ตรวจสอบซ้ำ username
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'ชื่อผู้ใช้นี้มีอยู่แล้ว';
        } else {
            // เพิ่ม user
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $username, $hashed, $role);
            if ($stmt->execute()) {
                $success = 'เพิ่มผู้ใช้เรียบร้อยแล้ว';
            } else {
                $error = 'เพิ่มผู้ใช้ไม่สำเร็จ';
            }
        }
        $stmt->close();
    }
}

// ลบผู้ใช้
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    if ($delete_id === $_SESSION['user_id']) {
        $error = 'คุณไม่สามารถลบตัวเองได้';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $delete_id);
        if ($stmt->execute()) {
            $success = 'ลบผู้ใช้เรียบร้อยแล้ว';
        } else {
            $error = 'ลบผู้ใช้ไม่สำเร็จ';
        }
        $stmt->close();
    }
}

// แก้ไขผู้ใช้ (เฉพาะ role) — ตัวอย่างง่าย
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $edit_id = (int)$_POST['user_id'];
    $role = in_array($_POST['role'], ['user', 'admin']) ? $_POST['role'] : 'user';

    if ($edit_id === $_SESSION['user_id'] && $role !== 'admin') {
        $error = 'คุณไม่สามารถเปลี่ยนสิทธิ์ตัวเองเป็น user ได้';
    } else {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param('si', $role, $edit_id);
        if ($stmt->execute()) {
            $success = 'แก้ไขผู้ใช้เรียบร้อยแล้ว';
        } else {
            $error = 'แก้ไขผู้ใช้ไม่สำเร็จ';
        }
        $stmt->close();
    }
}

// ดึงข้อมูลผู้ใช้ทั้งหมด (ยกเว้น admin ตัวเองสามารถลบตัวเองไม่ได้)
$result = $conn->query("SELECT id, username, role, created_at FROM users ORDER BY id ASC");

?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8" />
<title>Admin Panel - จัดการผู้ใช้</title>
<style>
  body {
    font-family: 'Segoe UI', sans-serif;
    background-color: #f7f9fc;
    margin: 20px;
  }
  table {
    border-collapse: collapse;
    width: 100%;
    max-width: 900px;
    margin-bottom: 30px;
  }
  th, td {
    border: 1px solid #ccc;
    padding: 10px 12px;
    text-align: center;
  }
  th {
    background-color: #007acc;
    color: #fff;
  }
  .success {
    color: green;
    margin-bottom: 15px;
  }
  .error {
    color: red;
    margin-bottom: 15px;
  }
  form {
    max-width: 400px;
    margin-bottom: 30px;
    background: #fff;
    padding: 15px 20px;
    border-radius: 8px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
  }
  input[type=text], input[type=password], select {
    width: 100%;
    padding: 8px 10px;
    margin: 8px 0 12px 0;
    border-radius: 5px;
    border: 1px solid #ccc;
    font-size: 15px;
  }
  input[type=submit] {
    background-color: #007acc;
    color: white;
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 600;
  }
  input[type=submit]:hover {
    background-color: #005fa3;
  }
  a.delete-link {
    color: #ff4c4c;
    text-decoration: none;
    font-weight: bold;
  }
  a.delete-link:hover {
    text-decoration: underline;
  }
</style>
</head>
<body>

<h1>Admin Panel - จัดการผู้ใช้</h1>

<?php if ($error): ?>
  <div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
  <div class="success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<h2>เพิ่มผู้ใช้ใหม่</h2>
<form method="post" autocomplete="off">
  <input type="hidden" name="action" value="add">
  <label>ชื่อผู้ใช้:</label>
  <input type="text" name="username" required>
  
  <label>รหัสผ่าน:</label>
  <input type="password" name="password" required>
  
  <label>สิทธิ์:</label>
  <select name="role">
    <option value="user" selected>user</option>
    <option value="admin">admin</option>
  </select>
  
  <input type="submit" value="เพิ่มผู้ใช้">
</form>

<h2>รายชื่อผู้ใช้</h2>
<table>
  <thead>
    <tr>
      <th>ID</th>
      <th>ชื่อผู้ใช้</th>
      <th>สิทธิ์</th>
      <th>วันที่สร้าง</th>
      <th>จัดการ</th>
    </tr>
  </thead>
  <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
      <td><?= $row['id'] ?></td>
      <td><?= htmlspecialchars($row['username']) ?></td>
      <td>
        <form method="post" style="margin:0;">
          <input type="hidden" name="action" value="edit">
          <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
          <select name="role" onchange="this.form.submit()" <?= $row['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
            <option value="user" <?= $row['role'] === 'user' ? 'selected' : '' ?>>user</option>
            <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
          </select>
        </form>
      </td>
      <td><?= $row['created_at'] ?></td>
      <td>
        <?php if ($row['id'] != $_SESSION['user_id']): ?>
          <a href="?delete=<?= $row['id'] ?>" class="delete-link" onclick="return confirm('ลบผู้ใช้นี้หรือไม่?');">ลบ</a>
        <?php else: ?>
          -
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
  </tbody>
</table>

<p><a href="dashboard.php">ไปหน้า Dashboard</a> | <a href="logout.php">ออกจากระบบ</a></p>

</body>
</html>

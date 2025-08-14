<?php
session_start();
require_once 'connectDB.php';

// ตรวจสอบสิทธิ์ admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// เพิ่มผู้เข้าแข่งขัน
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO contestants (name, email, phone) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $phone);
        $stmt->execute();
        $stmt->close();
        header("Location: contestants.php");
        exit;
    }
}

// ลบผู้เข้าแข่งขัน
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM contestants WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: contestants.php");
    exit;
}

// แก้ไขผู้เข้าแข่งขัน
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    $stmt = $conn->prepare("UPDATE contestants SET name=?, email=?, phone=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $email, $phone, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: contestants.php");
    exit;
}

// ดึงข้อมูลผู้เข้าแข่งขันทั้งหมด
$result = $conn->query("SELECT * FROM contestants ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการผู้เข้าแข่งขัน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #e6f0ff, #fff9f4);
            margin: 0;
            padding: 20px;
        }
        h1 {
            text-align: center;
            color: #115293;
            margin-bottom: 20px;
        }
        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 10px 20px rgba(0, 86, 179, 0.2);
        }
        form {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        input, button {
            padding: 10px;
            font-size: 14px;
        }
        input {
            flex: 1;
            border: 1px solid #a9c9ff;
            border-radius: 6px;
        }
        button {
            background: #6da9e4;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 6px;
            transition: 0.3s;
        }
        button:hover {
            background: #115293;
            transform: scale(1.05);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: center;
        }
        th {
            background: #6da9e4;
            color: white;
        }
        .btn-edit, .btn-delete {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
        }
        .btn-edit {
            background: #3498db;
        }
        .btn-delete {
            background: #e74c3c;
        }
        .btn-edit:hover {
            background: #217dbb;
        }
        .btn-delete:hover {
            background: #c0392b;
        }
    </style>
</head>
<body>

<h1>จัดการผู้เข้าแข่งขัน</h1>
<div class="container">
    <form method="POST">
        <input type="text" name="name" placeholder="ชื่อผู้เข้าแข่งขัน" required>
        <input type="email" name="email" placeholder="อีเมล">
        <input type="text" name="phone" placeholder="เบอร์โทร">
        <button type="submit" name="add">เพิ่ม</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>ชื่อ</th>
                <th>อีเมล</th>
                <th>เบอร์โทร</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td>
                        <form method="POST" style="display:inline-block;">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>
                            <input type="email" name="email" value="<?= htmlspecialchars($row['email']) ?>">
                            <input type="text" name="phone" value="<?= htmlspecialchars($row['phone']) ?>">
                            <button type="submit" name="edit" class="btn-edit">แก้ไข</button>
                        </form>
                        <a href="?delete=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('ลบผู้เข้าแข่งขันนี้?')">ลบ</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</body>
</html>

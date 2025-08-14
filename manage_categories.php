<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once 'connectDB.php';

$sql = "SELECT c.id AS category_id, c.name AS category_name, COUNT(cr.id) AS criteria_count
        FROM category c
        LEFT JOIN criteria cr ON c.id = cr.category_id
        GROUP BY c.id
        ORDER BY c.id";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการหมวดหมู่</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            padding: 20px;
            background: #fdf6f0;
        }
        h1 { color: #3a5078; }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 2px 8px rgba(90, 113, 166, 0.15);
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #a0bedf;
        }
        td.actions {
            white-space: nowrap;
        }
        td.actions a {
            background-color: #7f9fc9;
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            margin-left: 6px;
            text-decoration: none;
        }
        td.actions a.delete {
            background-color: #f44336;
        }
        td.actions a.delete:hover {
            background-color: #d32f2f;
        }
    </style>
</head>
<body>

<h1>จัดการหมวดหมู่</h1>

<table>
    <thead>
        <tr>
            <th>ชื่อหมวดหมู่</th>
            <th>จำนวนหัวข้อ</th>
            <th>จัดการ</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td><?= $row['criteria_count'] ?></td>
                <td class="actions">
                    <a href="edit.php?id=<?= $row['category_id'] ?>">แก้ไข</a>
                    <a href="delete.php?type=category&id=<?= $row['category_id'] ?>"
                       class="delete"
                       onclick="return confirm('คุณแน่ใจว่าต้องการลบหมวดหมู่นี้หรือไม่? การลบจะลบหัวข้อทั้งหมดในหมวดหมู่นี้ด้วย')">
                       ลบ
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>

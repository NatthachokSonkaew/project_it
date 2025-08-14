<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'judge') {
    header('Location: login.php');
    exit;
}

require_once 'connectDB.php';

// ดึงรายชื่อผู้เข้าแข่งขัน
$sql = "SELECT id, name, school FROM contestants ORDER BY name";
$result = $conn->query($sql);

$contestants = [];
while ($row = $result->fetch_assoc()) {
    $contestants[] = $row;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายการผู้เข้าแข่งขัน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: #fdf6f0;
            margin: 0;
            padding: 40px 60px;
            color: #3a3a3a;
        }
        h1 {
            text-align: center;
            font-size: 36px;
            color: #3a5078;
            margin-bottom: 30px;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff5f7;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(90, 113, 166, 0.15);
            overflow: hidden;
        }
        th, td {
            padding: 15px 20px;
            border-bottom: 1px solid #f7d8d9;
            text-align: left;
            transition: background-color 0.3s ease;
        }
        th {
            background-color: #a0bedf;
            color: #3a3a3a;
            font-weight: 600;
        }
        tr:hover td {
            background-color: #f1f9ff;
            cursor: pointer;
        }
        a.btn-evaluate {
            background-color: #6da9e4;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }
        a.btn-evaluate:hover {
            background-color: #115293;
        }
        .sidebar {
            position: fixed;
            top: 0;
            right: 0;
            height: 100%;
            width: 40px;
            background-color: #cce5ff;
            transition: width 0.3s ease;
            overflow-x: hidden;
            z-index: 1000;
        }
        .sidebar:hover {
            width: 240px;
        }
        .sidebar .content {
            opacity: 0;
            transition: opacity 0.3s ease;
            padding: 20px;
        }
        .sidebar:hover .content {
            opacity: 1;
        }
        .sidebar .username {
            font-weight: bold;
            margin-bottom: 15px;
        }
        .sidebar a {
            display: block;
            color: #333;
            text-decoration: none;
            margin: 8px 0;
            font-size: 16px;
            background: #e3f2fd;
            padding: 8px 10px;
            border-radius: 4px;
        }
        .sidebar a:hover {
            background-color: #bbdefb;
        }
        .sidebar .logout {
            margin-top: 20px;
            background-color: #f44336;
            color: white;
        }
        .sidebar .logout:hover {
            background-color: #d32f2f;
        }
    </style>
</head>
<body>

<!-- แถบด้านขวา -->
<div class="sidebar">
    <div class="content">
        <div class="username">
            สวัสดี, <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)
        </div>

        <a href="judge_dashboard.php">หน้าหลักกรรมการ</a>
        <a href="logout.php" class="logout">ออกจากระบบ</a>
    </div>
</div>

<h1>รายการผู้เข้าแข่งขัน</h1>

<?php if (count($contestants) === 0): ?>
    <p style="text-align:center; font-style: italic; color: #777;">ไม่มีผู้เข้าแข่งขันในระบบ</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>ชื่อผู้เข้าแข่งขัน</th>
                <th>โรงเรียน</th>
                <th>ประเมินคะแนน</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contestants as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><?= htmlspecialchars($c['school']) ?></td>
                    <td>
                        <a class="btn-evaluate" href="judge_score.php?contestant_id=<?= $c['id'] ?>">ประเมินคะแนน</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

</body>
</html>

<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

require_once 'connectDB.php';

// ตรวจสอบสถานะการสมัครของ user
$isRegistered = false;
if ($_SESSION['role'] === 'user') {
    $stmt = $conn->prepare("SELECT id FROM contestants WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $isRegistered = true;
    }
}

// ดึงข้อมูลหมวดหมู่และหัวข้อ
$sql = "SELECT c.id AS category_id, c.name AS category_name, cr.id AS criteria_id, cr.topic, cr.score
        FROM category c
        LEFT JOIN criteria cr ON c.id = cr.category_id
        ORDER BY c.id, cr.id";
$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $catId = $row['category_id'];
    if (!isset($data[$catId])) {
        $data[$catId] = [
            'name' => $row['category_name'],
            'criteria' => []
        ];
    }
    if ($row['criteria_id'] !== null) {
        $data[$catId]['criteria'][] = [
            'id' => $row['criteria_id'],
            'topic' => $row['topic'],
            'score' => $row['score'],
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>คะแนนการประกวด</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: #fdf6f0;
            margin: 0;
            padding: 40px;
            padding-right: 60px;
            color: #3a3a3a;
        }

        h1.main-title {
            text-align: center;
            font-size: 36px;
            color: #3a5078;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .sidebar {
            position: fixed;
            top: 0;
            right: 0;
            height: 100%;
            width: 50px;
            background-color: #cce5ff;
            transition: width 0.3s ease;
            overflow-x: hidden;
            z-index: 1000;
            box-shadow: -2px 0 5px rgba(0,0,0,0.1);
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
            margin-bottom: 10px;
        }

        .register-status {
            margin: 10px 0;
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: bold;
            text-align: center;
        }
        .registered { background: #d4edda; color: #155724; }
        .not-registered { background: #f8d7da; color: #721c24; }

        .sidebar a {
            display: block;
            color: #333;
            text-decoration: none;
            margin: 8px 0;
            font-size: 16px;
            background: #e3f2fd;
            padding: 8px 10px;
            border-radius: 4px;
            transition: all 0.2s ease;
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

        h2 {
            margin-top: 40px;
            font-size: 22px;
            color: #5a7fa6;
            border-left: 5px solid #f7c6c7;
            padding-left: 10px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff5f7;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(90, 113, 166, 0.15);
            overflow: hidden;
        }

        th {
            background-color: #a0bedf;
            color: #3a3a3a;
            padding: 12px 15px;
            font-weight: 600;
            text-align: left;
        }

        th.score, th.actions {
            text-align: right;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f7d8d9;
            transition: transform 0.2s ease, background-color 0.2s ease;
        }

        tr:hover td {
            transform: translateX(5px);
            background-color: #f1f9ff;
        }

        td.score {
            text-align: right;
            font-weight: bold;
            color: #6b7a8f;
            font-family: monospace;
        }

        td.actions {
            text-align: right;
            white-space: nowrap;
        }

        td.actions a {
            background-color: #7f9fc9;
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            margin-left: 6px;
            font-size: 14px;
            text-decoration: none;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        td.actions a:hover {
            background-color: #5a7fa6;
            transform: scale(1.05);
        }

        @media screen and (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }

            tr {
                margin-bottom: 15px;
            }

            td {
                padding-left: 50%;
                position: relative;
                text-align: left;
            }

            td::before {
                position: absolute;
                left: 15px;
                width: 45%;
                white-space: nowrap;
                font-weight: bold;
                color: #7d7d7d;
            }

            td:nth-child(1)::before { content: "หัวข้อ:"; }
            td:nth-child(2)::before { content: "คะแนน:"; }
            td:nth-child(3)::before { content: "จัดการ:"; }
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

        <!-- สถานะการสมัครย้ายมาไว้ใน sidebar -->
        <?php if ($_SESSION['role'] === 'user'): ?>
            <div class="register-status <?= $isRegistered ? 'registered' : 'not-registered' ?>">
                <?= $isRegistered ? 'คุณได้สมัครเข้าแข่งขันแล้ว' : 'คุณยังไม่ได้สมัครเข้าแข่งขัน' ?>
            </div>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="add_category.php">+ เพิ่มหมวดหมู่</a>
            <a href="add.php">+ เพิ่มหัวข้อ</a>
            <a href="manage_categories.php">จัดการหมวดหมู่</a>
            <a href="manage_criteria.php">จัดการหัวข้อ</a>
        <?php elseif ($_SESSION['role'] === 'judge'): ?>
            <a href="evaluate.php">ประเมินคะแนน</a>    
        <?php elseif ($_SESSION['role'] === 'user'): ?>
            <a href="register_contestant.php">สมัครเข้าแข่งขัน</a>
        <?php endif; ?>
        <a href="view_scores.php">ดูคะแนน</a>

        <a href="logout.php" class="logout">ออกจากระบบ</a>
    </div>
</div>

<h1 class="main-title">กิจกรรมพานไหว้ครู</h1>

<?php foreach ($data as $catId => $catData): ?>
    <h2><?= htmlspecialchars($catData['name']) ?> (100 คะแนน)</h2>

    <?php if (empty($catData['criteria'])): ?>
        <p><em>ยังไม่มีหัวข้อในหมวดหมู่นี้</em></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>หัวข้อ</th>
                    <th class="score">คะแนน</th>
                    <th class="actions">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($catData['criteria'] as $criteria): ?>
                    <tr>
                        <td><?= htmlspecialchars($criteria['topic']) ?></td>
                        <td class="score"><?= $criteria['score'] ?> คะแนน</td>
                        <td class="actions">
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                <a href="edit.php?id=<?= $criteria['id'] ?>">แก้ไข</a>
                                <a href="delete.php?type=criteria&id=<?= $criteria['id'] ?>"
                                   onclick="return confirm('คุณแน่ใจว่าต้องการลบหัวข้อนี้หรือไม่?')">ลบ</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endforeach; ?>

</body>
</html>

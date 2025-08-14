<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'judge') {
    header('Location: login.php');
    exit;
}

require_once 'connectDB.php';

// ดึง id ผู้เข้าแข่งขันจาก URL
if (!isset($_GET['contestant_id']) || !is_numeric($_GET['contestant_id'])) {
    header('Location: contestants.php'); // กลับไปหน้ารายชื่อผู้เข้าแข่งขันถ้าไม่มี id
    exit;
}

$contestant_id = intval($_GET['contestant_id']);

// ดึงข้อมูลผู้เข้าแข่งขัน
$stmt = $conn->prepare("SELECT id, name, school, contact FROM contestants WHERE id = ?");
$stmt->bind_param("i", $contestant_id);
$stmt->execute();
$contestant = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$contestant) {
    echo "ไม่พบผู้เข้าแข่งขันนี้";
    exit;
}

// ดึงข้อมูลหมวดหมู่และหัวข้อพร้อมคะแนนสูงสุด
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

// ดึงคะแนนเดิมของกรรมการคนนี้สำหรับผู้เข้าแข่งขันนี้
$existingScores = [];
$stmt = $conn->prepare("SELECT criteria_id, score FROM scores WHERE judge_id = ? AND contestant_id = ?");
$stmt->bind_param("ii", $_SESSION['user_id'], $contestant_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $existingScores[$row['criteria_id']] = $row['score'];
}
$stmt->close();

// ถ้าส่งแบบฟอร์ม
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['scores'] as $criteria_id => $score) {
        $criteria_id = intval($criteria_id);
        $score = intval($score);
        if ($score < 0) $score = 0;

        // ดึงคะแนนสูงสุดของ criteria
        $stmt = $conn->prepare("SELECT score FROM criteria WHERE id = ?");
        $stmt->bind_param("i", $criteria_id);
        $stmt->execute();
        $max_score = $stmt->get_result()->fetch_assoc()['score'] ?? 0;
        $stmt->close();

        if ($score > $max_score) {
            $score = $max_score;
        }

        // เช็คว่ามีคะแนนเดิมหรือยัง
        $stmt = $conn->prepare("SELECT id FROM scores WHERE judge_id = ? AND contestant_id = ? AND criteria_id = ?");
        $stmt->bind_param("iii", $_SESSION['user_id'], $contestant_id, $criteria_id);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($exists) {
            // อัพเดตคะแนน
            $stmt = $conn->prepare("UPDATE scores SET score = ? WHERE judge_id = ? AND contestant_id = ? AND criteria_id = ?");
            $stmt->bind_param("iiii", $score, $_SESSION['user_id'], $contestant_id, $criteria_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // แทรกคะแนนใหม่
            $stmt = $conn->prepare("INSERT INTO scores (judge_id, contestant_id, criteria_id, score) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiii", $_SESSION['user_id'], $contestant_id, $criteria_id, $score);
            $stmt->execute();
            $stmt->close();
        }
    }

    header("Location: judge_score.php?contestant_id=$contestant_id&saved=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ประเมินคะแนน: <?= htmlspecialchars($contestant['name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: #fdf6f0;
            margin: 0;
            padding: 40px 60px 40px 40px;
            color: #3a3a3a;
        }
        h1, h2 {
            color: #3a5078;
            font-weight: bold;
            margin-bottom: 20px;
        }
        h1 {
            font-size: 32px;
        }
        h2 {
            font-size: 24px;
            border-left: 5px solid #f7c6c7;
            padding-left: 12px;
            margin-top: 30px;
        }
        .contestant-info {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 40px;
            box-shadow: 0 2px 8px rgba(63, 81, 181, 0.15);
        }
        .contestant-info p {
            margin: 6px 0;
            font-size: 18px;
        }
        form {
            background: #fff5f7;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(90, 113, 166, 0.25);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th, td {
            padding: 14px 15px;
            text-align: left;
            border-bottom: 1px solid #f7d8d9;
            transition: background-color 0.3s ease;
        }
        th {
            background-color: #a0bedf;
            color: #3a3a3a;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f1f9ff;
        }
        input[type="number"] {
            width: 90px;
            padding: 6px 8px;
            font-size: 16px;
            border: 1px solid #a0bedf;
            border-radius: 6px;
            text-align: center;
            transition: border-color 0.3s ease;
        }
        input[type="number"]:focus {
            border-color: #3a5078;
            outline: none;
            box-shadow: 0 0 6px #3a5078aa;
        }
        .btn-submit {
            background-color: #3a5078;
            color: white;
            padding: 14px 40px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: block;
            margin: 0 auto;
            box-shadow: 0 4px 12px #3a5078bb;
        }
        .btn-submit:hover {
            background-color: #1f2e4b;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            border-radius: 8px;
            padding: 15px 25px;
            margin-bottom: 30px;
            font-size: 18px;
            text-align: center;
            box-shadow: 0 2px 10px #2e7d3240;
        }
        /* Sidebar style same as before */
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
            border-radius: 4px;
            padding: 8px 10px;
        }
        .sidebar .logout:hover {
            background-color: #d32f2f;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="content">
        <div class="username">
            สวัสดี, <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)
        </div>
        <a href="contestants.php">รายชื่อผู้เข้าแข่งขัน</a>
        <a href="logout.php" class="logout">ออกจากระบบ</a>
    </div>
</div>

<div style="max-width: 960px; margin: 0 auto;">
    <h1>ประเมินคะแนน: <?= htmlspecialchars($contestant['name']) ?></h1>

    <div class="contestant-info">
        <p><strong>ชื่อผู้เข้าแข่งขัน:</strong> <?= htmlspecialchars($contestant['name']) ?></p>
        <p><strong>โรงเรียน:</strong> <?= htmlspecialchars($contestant['school']) ?></p>
        <p><strong>ติดต่อ:</strong> <?= htmlspecialchars($contestant['contact']) ?></p>
    </div>

    <?php if (isset($_GET['saved'])): ?>
        <div class="success-message">บันทึกคะแนนเรียบร้อยแล้ว!</div>
    <?php endif; ?>

    <form method="post" action="">
        <?php foreach ($data as $catId => $catData): ?>
            <h2><?= htmlspecialchars($catData['name']) ?></h2>
            <?php if (empty($catData['criteria'])): ?>
                <p><em>ยังไม่มีหัวข้อในหมวดหมู่นี้</em></p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>หัวข้อ</th>
                            <th>คะแนนสูงสุด</th>
                            <th>ให้คะแนน</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($catData['criteria'] as $criteria): ?>
                            <tr>
                                <td><?= htmlspecialchars($criteria['topic']) ?></td>
                                <td><?= $criteria['score'] ?></td>
                                <td>
                                    <input type="number" name="scores[<?= $criteria['id'] ?>]" 
                                           min="0" max="<?= $criteria['score'] ?>" 
                                           value="<?= isset($existingScores[$criteria['id']]) ? $existingScores[$criteria['id']] : '' ?>"
                                           required>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endforeach; ?>

        <button type="submit" class="btn-submit">บันทึกคะแนน</button>
    </form>
</div>

</body>
</html>

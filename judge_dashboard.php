<?php
session_start();
require_once 'connectDB.php';

// ตรวจสอบสิทธิ์การเข้าถึง
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'judge') {
    header('Location: login.php');
    exit;
}

$judge_id = $_SESSION['user_id'];

// ดึงข้อมูลผู้เข้าแข่งขัน
$contestants = [];
$resContestants = $conn->query("SELECT id, name FROM contestants ORDER BY id");
while ($row = $resContestants->fetch_assoc()) {
    $contestants[$row['id']] = $row['name'];
}

// ดึงข้อมูลหมวดหมู่และหัวข้อ
$sql = "SELECT c.id AS category_id, c.name AS category_name, cr.id AS criteria_id, cr.topic, cr.score AS max_score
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
    if ($row['criteria_id']) {
        $data[$catId]['criteria'][] = $row;
    }
}

// ดึงคะแนนเดิมของกรรมการ
$existingScores = [];
$scoreQuery = $conn->prepare("SELECT contestant_id, criteria_id, score FROM scores WHERE judge_id = ?");
$scoreQuery->bind_param("i", $judge_id);
$scoreQuery->execute();
$scoreResult = $scoreQuery->get_result();

while ($scoreRow = $scoreResult->fetch_assoc()) {
    $existingScores[$scoreRow['contestant_id']][$scoreRow['criteria_id']] = $scoreRow['score'];
}
$scoreQuery->close();

// เมื่อบันทึกคะแนน
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['scores'])) {
    foreach ($_POST['scores'] as $contestant_id => $criteria_scores) {
        foreach ($criteria_scores as $criteria_id => $score) {
            if (is_numeric($score)) {
                $criteria_id = intval($criteria_id);
                $score = intval($score);
                $contestant_id = intval($contestant_id);

                // ดึง category ของ criteria นี้
                $catQuery = $conn->prepare("SELECT category_id FROM criteria WHERE id = ?");
                $catQuery->bind_param("i", $criteria_id);
                $catQuery->execute();
                $catResult = $catQuery->get_result();
                $catRow = $catResult->fetch_assoc();
                $category_id = $catRow['category_id'] ?? 0;
                $catQuery->close();

                // ตรวจสอบว่ามีคะแนนเดิมหรือไม่
                $check = $conn->prepare("SELECT id FROM scores WHERE judge_id = ? AND contestant_id = ? AND criteria_id = ?");
                $check->bind_param("iii", $judge_id, $contestant_id, $criteria_id);
                $check->execute();
                $checkResult = $check->get_result();

                if ($checkResult->num_rows > 0) {
                    $update = $conn->prepare("UPDATE scores SET score = ? WHERE judge_id = ? AND contestant_id = ? AND criteria_id = ?");
                    $update->bind_param("iiii", $score, $judge_id, $contestant_id, $criteria_id);
                    $update->execute();
                    $update->close();
                } else {
                    $insert = $conn->prepare("INSERT INTO scores (judge_id, contestant_id, category_id, criteria_id, score) VALUES (?, ?, ?, ?, ?)");
                    $insert->bind_param("iiiii", $judge_id, $contestant_id, $category_id, $criteria_id, $score);
                    $insert->execute();
                    $insert->close();
                }
                $check->close();
            }
        }
    }
    header("Location: judge_dashboard.php?saved=1");
    exit;
}

// คำนวณคะแนนรวม
$totalScore = 0;
foreach ($existingScores as $contestantScores) {
    foreach ($contestantScores as $s) {
        $totalScore += $s;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ระบบกรรมการประเมินคะแนน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #e6f0ff, #fff9f4);
            margin: 0;
            padding: 30px;
            color: #333;
        }
        h1 {
            text-align: center;
            color: #115293;
            font-size: 32px;
            margin-bottom: 10px;
        }
        .total-score {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #2e7d32;
            background: #e8f5e9;
            padding: 10px;
            border-radius: 8px;
            display: inline-block;
            margin-left: 50%;
            transform: translateX(-50%);
        }
        .container {
            max-width: 1000px;
            margin: auto;
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 10px 25px rgba(0, 86, 179, 0.15);
        }
        h2 {
            font-size: 22px;
            color: #3a70cc;
            margin-top: 25px;
            border-left: 5px solid #6da9e4;
            padding-left: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: center;
        }
        th {
            background: #a9c9ff;
            color: #fff;
        }
        input[type="number"] {
            width: 80px;
            padding: 5px;
            border: 1px solid #a9c9ff;
            border-radius: 6px;
            text-align: center;
            transition: 0.3s;
        }
        input[type="number"]:focus {
            border-color: #115293;
            transform: scale(1.05);
        }
        .btn-save {
            display: inline-block;
            background: #6da9e4;
            color: white;
            border: none;
            padding: 12px 25px;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
            transition: background 0.3s, transform 0.3s;
        }
        .btn-save:hover {
            background: #115293;
            transform: translateY(-3px);
        }
        .success {
            text-align: center;
            color: green;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .contestant-name {
            font-size: 18px;
            font-weight: bold;
            color: #444;
            margin-top: 30px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<h1>ระบบกรรมการประเมินคะแนน</h1>
<div class="total-score">คะแนนรวมของคุณ: <?= $totalScore ?> คะแนน</div>

<div class="container">
    <?php if (isset($_GET['saved'])): ?>
        <div class="success">บันทึกคะแนนเรียบร้อยแล้ว!</div>
    <?php endif; ?>

    <form method="post">
        <?php foreach ($contestants as $contestant_id => $contestant_name): ?>
            <div class="contestant-name">ผู้เข้าแข่งขัน: <?= htmlspecialchars($contestant_name) ?></div>
            <?php foreach ($data as $catId => $cat): ?>
                <h2><?= htmlspecialchars($cat['name']) ?></h2>
                <table>
                    <thead>
                        <tr>
                            <th>หัวข้อ</th>
                            <th>คะแนนสูงสุด</th>
                            <th>ให้คะแนน</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cat['criteria'] as $criteria): ?>
                            <tr>
                                <td><?= htmlspecialchars($criteria['topic']) ?></td>
                                <td><?= htmlspecialchars($criteria['max_score']) ?></td>
                                <td>
                                    <input type="number" 
                                           name="scores[<?= $contestant_id ?>][<?= $criteria['criteria_id'] ?>]" 
                                           min="0" 
                                           max="<?= $criteria['max_score'] ?>" 
                                           value="<?= isset($existingScores[$contestant_id][$criteria['criteria_id']]) ? $existingScores[$contestant_id][$criteria['criteria_id']] : '' ?>"
                                           required>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <button type="submit" class="btn-save">บันทึกคะแนน</button>
    </form>
</div>

</body>
</html>

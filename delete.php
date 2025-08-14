<?php
session_start();
require_once 'connectDB.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? null;
$type = $_GET['type'] ?? null;
$message = '';
$success = false;

if ($id && is_numeric($id) && $type) {
    if ($type === 'category') {
        // ตรวจสอบว่ามี category นี้หรือไม่
        $stmtCheck = $conn->prepare("SELECT id FROM category WHERE id = ?");
        $stmtCheck->bind_param("i", $id);
        $stmtCheck->execute();
        $resultCheck = $stmtCheck->get_result();

        if ($resultCheck->num_rows > 0) {
            // ลบ criteria ทั้งหมดในหมวดหมู่นี้
            $stmtDeleteCriteria = $conn->prepare("DELETE FROM criteria WHERE category_id = ?");
            $stmtDeleteCriteria->bind_param("i", $id);
            $stmtDeleteCriteria->execute();
            $stmtDeleteCriteria->close();

            // ลบ category
            $stmtDeleteCategory = $conn->prepare("DELETE FROM category WHERE id = ?");
            $stmtDeleteCategory->bind_param("i", $id);
            if ($stmtDeleteCategory->execute()) {
                $message = "✅ ลบหมวดหมู่และหัวข้อที่เกี่ยวข้องเรียบร้อยแล้ว";
                $success = true;
            } else {
                $message = "❌ เกิดข้อผิดพลาดขณะลบหมวดหมู่";
            }
            $stmtDeleteCategory->close();
        } else {
            $message = "❌ ไม่พบหมวดหมู่ที่ต้องการลบ";
        }
        $stmtCheck->close();

    } elseif ($type === 'criteria') {
        // ตรวจสอบว่ามี criteria นี้หรือไม่
        $stmtCheck = $conn->prepare("SELECT id FROM criteria WHERE id = ?");
        $stmtCheck->bind_param("i", $id);
        $stmtCheck->execute();
        $resultCheck = $stmtCheck->get_result();

        if ($resultCheck->num_rows > 0) {
            $stmtDelete = $conn->prepare("DELETE FROM criteria WHERE id = ?");
            $stmtDelete->bind_param("i", $id);
            if ($stmtDelete->execute()) {
                $message = "✅ ลบหัวข้อเรียบร้อยแล้ว";
                $success = true;
            } else {
                $message = "❌ เกิดข้อผิดพลาดขณะลบหัวข้อ";
            }
            $stmtDelete->close();
        } else {
            $message = "❌ ไม่พบหัวข้อที่ต้องการลบ";
        }
        $stmtCheck->close();

    } else {
        $message = "❌ ประเภทข้อมูลไม่ถูกต้อง";
    }
} else {
    $message = "❌ ข้อมูลไม่ถูกต้อง";
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <title>ผลการลบข้อมูล</title>
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #fdf6f0;
            color: #3a3a3a;
            padding: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background-color: #fff5f7;
            padding: 30px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(160, 190, 223, 0.4);
            max-width: 400px;
            text-align: center;
        }
        .message {
            font-size: 18px;
            margin-bottom: 25px;
            color: <?= $success ? '#3a7d44' : '#d1486e' ?>;
            font-weight: bold;
        }
        a.button {
            display: inline-block;
            background-color: #a0bedf;
            color: white;
            padding: 10px 25px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }
        a.button:hover {
            background-color: #5a7fa6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="message"><?= htmlspecialchars($message) ?></div>
        <a href="<?= $type === 'category' ? 'manage_categories.php' : 'index.php' ?>" class="button">กลับ</a>
    </div>
</body>
</html>

<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] !== 'judge') {
    die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้");
}

require_once 'connectDB.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contestant_id = intval($_POST['contestant_id']);
    $scores = $_POST['score'] ?? [];

    $judge_id = $_SESSION['user_id']; // ต้องมี user_id ใน session

    // ตรวจสอบว่ามีคะแนนถูกส่งมาหรือไม่
    if ($contestant_id > 0 && !empty($scores)) {

        foreach ($scores as $criteria_id => $score_obtained) {
            $criteria_id = intval($criteria_id);
            $score_obtained = floatval($score_obtained);

            // ตรวจสอบว่าผู้ตัดสินนี้ได้ให้คะแนนหัวข้อนี้แล้วหรือยัง
            $stmt_check = $conn->prepare("SELECT id FROM contestant_scores WHERE contestant_id=? AND criteria_id=? AND judge_id=?");
            $stmt_check->bind_param("iii", $contestant_id, $criteria_id, $judge_id);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();

            if ($result_check->num_rows > 0) {
                // อัปเดตคะแนนถ้ามีแล้ว
                $stmt_update = $conn->prepare("UPDATE contestant_scores SET score_obtained=?, updated_at=NOW() WHERE contestant_id=? AND criteria_id=? AND judge_id=?");
                $stmt_update->bind_param("diii", $score_obtained, $contestant_id, $criteria_id, $judge_id);
                $stmt_update->execute();
                $stmt_update->close();
            } else {
                // แทรกคะแนนใหม่
                $stmt_insert = $conn->prepare("INSERT INTO contestant_scores (contestant_id, criteria_id, judge_id, score_obtained, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt_insert->bind_param("iiid", $contestant_id, $criteria_id, $judge_id, $score_obtained);
                $stmt_insert->execute();
                $stmt_insert->close();
            }
            $stmt_check->close();
        }

        // redirect กลับ evaluate.php พร้อม success
        header("Location: evaluate.php?contestant_id={$contestant_id}&success=1");
        exit;
    } else {
        die("ไม่มีคะแนนให้บันทึก");
    }
} else {
    die("Method ไม่ถูกต้อง");
}

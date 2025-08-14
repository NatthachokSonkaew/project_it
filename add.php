<?php
require_once 'connectDB.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = trim($_POST['category_name'] ?? '');
    $main_topic = trim($_POST['main_topic'] ?? '');
    $main_score = intval($_POST['main_score'] ?? 0);

    // หัวข้อย่อยจะส่งมาเป็น array
    $sub_topics = $_POST['sub_topic'] ?? [];
    $sub_scores = $_POST['sub_score'] ?? [];

    if ($category_name !== '' && $main_topic !== '') {
        // เพิ่มประเภทก่อน
        $stmt_cat = $conn->prepare("INSERT INTO category (name) VALUES (?)");
        $stmt_cat->bind_param("s", $category_name);
        $stmt_cat->execute();
        $category_id = $stmt_cat->insert_id;
        $stmt_cat->close();

        // เพิ่มหัวข้อหลัก
        $stmt_main = $conn->prepare("INSERT INTO criteria (category_id, topic, score) VALUES (?, ?, ?)");
        $stmt_main->bind_param("isi", $category_id, $main_topic, $main_score);
        $stmt_main->execute();
        $main_criteria_id = $stmt_main->insert_id;
        $stmt_main->close();

        // เพิ่มหัวข้อย่อย ถ้ามี
        if (is_array($sub_topics)) {
            $stmt_sub = $conn->prepare("INSERT INTO criteria (category_id, topic, score) VALUES (?, ?, ?)");
            foreach ($sub_topics as $index => $sub_topic) {
                $sub_topic = trim($sub_topic);
                if ($sub_topic === '') continue;
                $sub_score = intval($sub_scores[$index] ?? 0);
                $stmt_sub->bind_param("isi", $category_id, $sub_topic, $sub_score);
                $stmt_sub->execute();
            }
            $stmt_sub->close();
        }

        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <title>เพิ่มประเภท หัวข้อหลัก และหัวข้อย่อย</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet" />
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #fdf6f0;
            padding: 40px;
            color: #3a3a3a;
            display: flex;
            justify-content: center;
        }
        form {
            background: #fff5f7;
            padding: 30px 40px;
            border-radius: 10px;
            box-shadow: 0 6px 15px rgba(90, 113, 166, 0.15);
            width: 100%;
            max-width: 500px;
        }
        h1 {
            text-align: center;
            color: #3a5078;
            margin-bottom: 30px;
            font-weight: bold;
            font-size: 28px;
        }
        label {
            display: block;
            margin-bottom: 10px;
            font-size: 18px;
            color: #5a7fa6;
        }
        input[type="text"], input[type="number"] {
            width: 100%;
            padding: 10px 15px;
            margin-top: 6px;
            margin-bottom: 20px;
            border: 2px solid #a0bedf;
            border-radius: 6px;
            font-size: 16px;
            color: #3a3a3a;
            transition: border-color 0.3s ease;
        }
        input[type="text"]:focus, input[type="number"]:focus {
            outline: none;
            border-color: #5a7fa6;
            box-shadow: 0 0 5px rgba(90, 127, 166, 0.5);
        }
        .sub-topic-row {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        .sub-topic-row input[type="text"] {
            flex: 3;
        }
        .sub-topic-row input[type="number"] {
            flex: 1;
        }
        button.add-sub-topic {
            background-color: #a0bedf;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            margin-bottom: 20px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }
        button.add-sub-topic:hover {
            background-color: #5a7fa6;
        }
        .actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 10px;
        }
        button.submit-btn, a.button-cancel {
            background-color: #a0bedf;
            color: white;
            padding: 12px 28px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            user-select: none;
            transition: background-color 0.3s ease;
        }
        button.submit-btn:hover {
            background-color: #5a7fa6;
        }
        a.button-cancel {
            background-color: #d1486e;
        }
        a.button-cancel:hover {
            background-color: #a13253;
        }
        button.remove-sub-topic {
            background-color: #d1486e;
            border: none;
            color: white;
            padding: 0 10px;
            border-radius: 4px;
            cursor: pointer;
            height: 32px;
            align-self: center;
            transition: background-color 0.3s ease;
        }
        button.remove-sub-topic:hover {
            background-color: #a13253;
        }
    </style>
</head>
<body>

<form method="post" id="criteria-form">
    <h1>เพิ่มประเภทและหัวข้อ</h1>

    <label>ชื่อประเภทใหม่:</label>
    <input type="text" name="category_name" required placeholder="เช่น ประเภทดนตรี" />

    <label>หัวข้อหลัก:</label>
    <input type="text" name="main_topic" required placeholder="เช่น การร้องเพลง" />

    <label>คะแนนหัวข้อหลัก:</label>
    <input type="number" name="main_score" min="0" max="100" value="0" required />

    <label>หัวข้อย่อย:</label>
    <div id="sub-topics-container">
        <div class="sub-topic-row">
            <input type="text" name="sub_topic[]" placeholder="หัวข้อย่อย เช่น การแสดงออก" />
            <input type="number" name="sub_score[]" placeholder="คะแนน" min="0" max="100" />
            <button type="button" class="remove-sub-topic" onclick="removeSubTopic(this)">✕</button>
        </div>
    </div>

    <button type="button" class="add-sub-topic" onclick="addSubTopic()">+ เพิ่มหัวข้อย่อย</button>

    <div class="actions">
        <button type="submit" class="submit-btn">บันทึก</button>
        <a href="index.php" class="button-cancel">ยกเลิก</a>
    </div>
</form>

<script>
    function addSubTopic() {
        const container = document.getElementById('sub-topics-container');
        const div = document.createElement('div');
        div.className = 'sub-topic-row';
        div.innerHTML = `
            <input type="text" name="sub_topic[]" placeholder="หัวข้อย่อย เช่น การแสดงออก" />
            <input type="number" name="sub_score[]" placeholder="คะแนน" min="0" max="100" />
            <button type="button" class="remove-sub-topic" onclick="removeSubTopic(this)">✕</button>
        `;
        container.appendChild(div);
    }

    function removeSubTopic(btn) {
        const row = btn.parentNode;
        row.parentNode.removeChild(row);
    }
</script>

</body>
</html>

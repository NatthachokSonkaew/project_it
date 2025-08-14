<?php
require_once 'connectDB.php';

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'];
    $topic = $_POST['topic'];
    $score = $_POST['score'];

    $stmt = $conn->prepare("UPDATE criteria SET category_id = ?, topic = ?, score = ? WHERE id = ?");
    $stmt->bind_param("isii", $category_id, $topic, $score, $id);
    $stmt->execute();

    header("Location: index.php");
    exit;
}

// ดึงข้อมูลเดิม
$stmt = $conn->prepare("SELECT * FROM criteria WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// ดึงหมวดหมู่
$categories = $conn->query("SELECT * FROM category");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8" />
    <title>แก้ไขหัวข้อ</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet" />
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #fdf6f0;
            color: #3a3a3a;
            padding: 40px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }

        form {
            background: #fff5f7;
            padding: 30px 40px;
            border-radius: 10px;
            box-shadow: 0 6px 15px rgba(90, 113, 166, 0.15);
            width: 100%;
            max-width: 480px;
        }

        h1 {
            text-align: center;
            color: #3a5078;
            margin-bottom: 30px;
            font-weight: bold;
            font-size: 28px;
            text-shadow: 1px 1px 2px rgba(197, 174, 178, 0.3);
        }

        label {
            display: block;
            margin-bottom: 20px;
            font-size: 18px;
            color: #5a7fa6;
        }

        select, input[type="text"], input[type="number"] {
            width: 100%;
            padding: 10px 15px;
            margin-top: 6px;
            border: 2px solid #a0bedf;
            border-radius: 6px;
            font-size: 16px;
            color: #3a3a3a;
            transition: border-color 0.3s ease;
        }

        select:focus, input[type="text"]:focus, input[type="number"]:focus {
            outline: none;
            border-color: #5a7fa6;
            box-shadow: 0 0 5px rgba(90, 127, 166, 0.5);
        }

        .actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        button, a.button-cancel {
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
            transition: background-color 0.3s ease;
            user-select: none;
        }

        button:hover {
            background-color: #5a7fa6;
        }

        a.button-cancel {
            background-color: #d1486e;
        }

        a.button-cancel:hover {
            background-color: #a13253;
        }

        @media screen and (max-width: 480px) {
            body {
                padding: 20px;
            }
            form {
                padding: 25px 20px;
            }
            label {
                font-size: 16px;
            }
            button, a.button-cancel {
                width: 100%;
                padding: 12px 0;
            }
            .actions {
                flex-direction: column;
                gap: 12px;
            }
        }
    </style>
</head>
<body>

<form method="post">
    <h1>แก้ไขหัวข้อ</h1>
    <label>หมวดหมู่:
        <select name="category_id" required>
            <?php while ($cat = $categories->fetch_assoc()): ?>
                <option value="<?= $cat['id'] ?>" <?= ($data['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </label>

    <label>หัวข้อ:
        <input type="text" name="topic" value="<?= htmlspecialchars($data['topic']) ?>" required>
    </label>

    <label>คะแนน:
        <input type="number" name="score" min="0" max="100" value="<?= $data['score'] ?>" required>
    </label>

    <div class="actions">
        <button type="submit">อัปเดต</button>
        <a href="index.php" class="button-cancel">ยกเลิก</a>
    </div>
</form>

</body>
</html>

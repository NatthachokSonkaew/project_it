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

// ตรวจสอบ contestant_id
$contestant_id = isset($_GET['contestant_id']) ? intval($_GET['contestant_id']) : 0;

if ($contestant_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM contestants WHERE id = ?");
    $stmt->bind_param("i", $contestant_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $contestant = $result->fetch_assoc();
    if (!$contestant) die("ไม่พบผู้เข้าแข่งขัน");
}

// ดึงผู้เข้าแข่งขันทั้งหมด
$contestants_result = $conn->query("SELECT * FROM contestants ORDER BY name");

// ดึง criteria แยกตาม category
$criteria_sql = "
    SELECT c.id AS category_id, c.name AS category_name, cr.id AS criteria_id, cr.topic, cr.score
    FROM category c
    LEFT JOIN criteria cr ON c.id = cr.category_id
    ORDER BY c.id, cr.id
";
$criteria_result = $conn->query($criteria_sql);

$categories = [];
while($row = $criteria_result->fetch_assoc()) {
    $catId = $row['category_id'];
    if (!isset($categories[$catId])) {
        $categories[$catId] = [
            'name' => $row['category_name'],
            'criteria' => []
        ];
    }
    if ($row['criteria_id'] !== null) {
        $categories[$catId]['criteria'][] = [
            'id' => $row['criteria_id'],
            'topic' => $row['topic'],
            'score' => $row['score']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ประเมินคะแนนผู้เข้าแข่งขัน</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
<style>
body { font-family: 'Sarabun', sans-serif; background:#fdf6f0; margin:0; padding:20px; color:#333; }
h1,h2 { text-align:center; color:#3a5078; }

.sidebar {
    position:fixed; top:0; right:0; width:50px; height:100%; background:#cce5ff;
    overflow-x:hidden; transition: width 0.3s ease; box-shadow: -2px 0 5px rgba(0,0,0,0.1);
}
.sidebar:hover { width:220px; }
.sidebar .content { opacity:0; padding:20px; transition: opacity 0.3s ease; }
.sidebar:hover .content { opacity:1; }
.sidebar .username { font-weight:bold; margin-bottom:15px; }
.sidebar a { display:block; margin:8px 0; padding:10px; background:#e3f2fd; color:#333; text-decoration:none; border-radius:6px; transition: all 0.2s ease; }
.sidebar a:hover { background:#bbdefb; transform: translateX(-3px); }
.sidebar .logout { background:#f44336; color:white; margin-top:15px; }
.sidebar .logout:hover { background:#d32f2f; transform: translateX(-3px); }

.table-container { margin-top:30px; overflow-x:auto; }
.category-section { margin-bottom:30px; }
.category-title {
    font-size:18px; color:#5a7fa6; background:#dce8f7;
    padding:8px 12px; border-radius:6px; margin-bottom:8px; cursor:pointer; transition: background 0.2s ease;
}
.category-title:hover { background:#b8d0f1; }

table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.1); }
th, td { padding:12px 15px; border-bottom:1px solid #ddd; text-align:left; }
th { background:#a0bedf; color:#fff; }
tr:hover td { background:#f1f9ff; }

input[type=number] {
    width:80px; padding:6px; border:1px solid #ccc; border-radius:4px; text-align:right; transition: all 0.2s ease;
}
input[type=number]:focus { border-color:#3a5078; box-shadow: 0 0 5px rgba(58,80,120,0.5); outline:none; }

button, .btn { background:#3a5078; color:#fff; padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-size:14px; margin-top:10px; text-decoration:none; display:inline-block; }
button:hover, .btn:hover { background:#2c3e65; transform: scale(1.05); }

.criteria-table { display: none; transition: all 0.3s ease; }
.criteria-table.active { display: table; }

.modal {
    display: none; position: fixed; z-index: 10000;
    left: 0; top: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.5); align-items: center; justify-content: center;
}
.modal.show { display:flex; }
.modal-content { background: #fff; padding: 20px 30px; border-radius: 10px; text-align:center; box-shadow: 0 4px 12px rgba(0,0,0,0.3); transform: scale(0.7); transition: all 0.3s ease; }
.modal.show .modal-content { transform: scale(1); }
.modal-content button { margin-top:15px; background:#3a5078; color:#fff; padding:6px 12px; border:none; border-radius:6px; cursor:pointer; }
.modal-content button:hover { background:#2c3e65; transform: scale(1.05);}
</style>
</head>
<body>

<div class="sidebar">
    <div class="content">
        <div class="username">สวัสดี, <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)</div>
        <a href="index.php">หน้าหลัก</a>
        <a href="logout.php" class="logout">ออกจากระบบ</a>
    </div>
</div>

<h1>ประเมินคะแนนผู้เข้าแข่งขัน</h1>

<?php if ($contestant_id <= 0): ?>
    <p>กรุณาเลือกผู้เข้าแข่งขันจากรายการด้านล่าง:</p>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ชื่อ</th>
                    <th>โรงเรียน</th>
                    <th>เบอร์โทร</th>
                    <th>เลือก</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $contestants_result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['school']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><a class="btn" href="evaluate.php?contestant_id=<?= $row['id'] ?>">ประเมิน</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <a class="btn" href="evaluate.php">← ย้อนกลับ</a>
    <h2>ประเมินผู้เข้าแข่งขัน: <?= htmlspecialchars($contestant['name']) ?></h2>
    <p>โรงเรียน: <?= htmlspecialchars($contestant['school']) ?></p>
    <p>เบอร์โทร: <?= htmlspecialchars($contestant['phone']) ?></p>

    <form id="scoreForm">
        <input type="hidden" name="contestant_id" value="<?= $contestant['id'] ?>">
        <div class="table-container">
            <?php foreach($categories as $catId => $cat): ?>
                <div class="category-section">
                    <div class="category-title"><?= htmlspecialchars($cat['name']) ?></div>
                    <table class="criteria-table">
                        <thead>
                            <tr>
                                <th>หัวข้อ</th>
                                <th>คะแนน</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cat['criteria'] as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['topic']) ?></td>
                                    <td><input type="number" name="score[<?= $c['id'] ?>]" min="0" max="<?= $c['score'] ?>" step="0.1" required></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit">บันทึกคะแนน</button>
    </form>
<?php endif; ?>

<div class="modal" id="successModal">
    <div class="modal-content">
        <h3>บันทึกคะแนนเรียบร้อย</h3>
        <button onclick="closeModal()">ตกลง</button>
    </div>
</div>

<script>
// toggle show/hide criteria table per category
document.querySelectorAll('.category-title').forEach(title => {
    title.addEventListener('click', () => {
        const table = title.nextElementSibling;
        table.classList.toggle('active');
    });
});

// modal functions
function closeModal() {
    document.getElementById('successModal').classList.remove('show');
}

// AJAX บันทึกคะแนน
const form = document.getElementById('scoreForm');
if(form){
    form.addEventListener('submit', function(e){
        e.preventDefault();
        const formData = new FormData(this);

        fetch('save_score.php', {
            method: 'POST',
            body: formData
        }).then(res => res.text()).then(res => {
            // แสดง modal
            document.getElementById('successModal').classList.add('show');
        }).catch(err => {
            alert('เกิดข้อผิดพลาดในการบันทึกคะแนน');
        });
    });
}

// จำกัด input ไม่เกิน max
document.querySelectorAll('input[type=number]').forEach(input=>{
    input.addEventListener('input', ()=>{
        const max = parseFloat(input.max);
        const val = parseFloat(input.value);
        if(val > max) input.value = max;
        if(val < 0) input.value = 0;
    });
});
</script>

</body>
</html>

<?php
session_start();
if(!isset($_SESSION['username'])) header('Location: login.php');
require_once 'connectDB.php';

// ดึงผู้เข้าแข่งขันทั้งหมด
$contestants = $conn->query("SELECT * FROM contestants ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// ดึง criteria + category
$criteria_result = $conn->query("
    SELECT c.id, c.topic, c.score, cat.id AS category_id, cat.name AS category_name
    FROM criteria c
    JOIN category cat ON c.category_id = cat.id
    ORDER BY cat.id, c.id
");
$criteria = [];
$categories = [];
while($c=$criteria_result->fetch_assoc()){
    $criteria[$c['id']]=$c;
    $categories[$c['category_id']] = $c['category_name'];
}

// ดึงคะแนนทั้งหมด
$scores_result = $conn->query("SELECT * FROM contestant_scores");
$scores=[];
while($s=$scores_result->fetch_assoc()){
    $scores[$s['contestant_id']][$s['criteria_id']] = $s['score'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>คะแนนผู้เข้าแข่งขัน</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
<style>
body { font-family: 'Sarabun', sans-serif; background:#fdf6f0; margin:0; padding:20px; padding-right:280px; transition: padding-right 0.3s; }
h1 { text-align:center; color:#3a5078; margin-bottom:20px; }

.sidebar { position:fixed; top:0; right:0; width:40px; height:100%; background:#cce5ff; transition: width 0.3s ease; overflow-x:hidden; z-index:1000; }
.sidebar:hover { width:250px; }
.sidebar .content { opacity:0; padding:20px; transition: opacity 0.3s ease; }
.sidebar:hover .content { opacity:1; }
.sidebar a { display:block; margin:8px 0; padding:8px; background:#e3f2fd; color:#333; text-decoration:none; border-radius:4px; transition: background 0.2s; }
.sidebar a:hover { background:#bbdefb; }
.sidebar .username { font-weight:bold; margin-bottom:10px; }
.sidebar .logout { background:#f44336; color:#fff; margin-top:15px; }
.sidebar .logout:hover { background:#d32f2f; }

.filter { display:flex; justify-content:center; gap:15px; margin-bottom:20px; flex-wrap:wrap; }
.filter select { padding:8px; border-radius:6px; border:1px solid #ccc; font-size:14px; }

.container { display:flex; flex-wrap:wrap; gap:20px; justify-content:center; }

.card { background:#fff; border-radius:8px; padding:20px; width:300px;
    box-shadow:0 2px 10px rgba(0,0,0,0.1); transition: transform 0.2s ease, box-shadow 0.2s ease;
    overflow:hidden;
}
.card:hover { transform: translateY(-5px); box-shadow:0 4px 20px rgba(0,0,0,0.15); }

.card h3 { margin-top:0; color:#3a5078; }
.card p { margin:5px 0; font-size:14px; color:#555; }

.score-list { list-style:none; padding:0; margin:10px 0; }
.score-list li { margin-bottom:10px; }
.score-label { display:flex; justify-content:space-between; margin-bottom:4px; font-size:14px; color:#333; }
.progress-bar { background:#e0e0e0; border-radius:8px; height:12px; overflow:hidden; }
.progress-fill { height:100%; width:0%; border-radius:8px; transition: width 0.6s ease, background-color 0.3s ease; }

.total-score { font-weight:bold; color:#2a5d9f; text-align:right; margin-top:10px; font-size:16px; }

@media (max-width:768px){
    body { padding-right:20px; }
    .card { width:90%; }
}
</style>
</head>
<body>

<div class="sidebar">
    <div class="content">
        <div class="username">สวัสดี, <?= htmlspecialchars($_SESSION['username']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)</div>
        <a href="index.php">หน้าหลัก</a>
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

<h1>คะแนนผู้เข้าแข่งขัน</h1>

<div class="filter">
    <select id="contestantFilter">
        <option value="">-- เลือกผู้เข้าแข่งขันทั้งหมด --</option>
        <?php foreach($contestants as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <select id="categoryFilter">
        <option value="">-- เลือกหมวดหมู่ทั้งหมด --</option>
        <?php foreach($categories as $id=>$name): ?>
            <option value="<?= $id ?>"><?= htmlspecialchars($name) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="container">
<?php foreach($contestants as $contestant): ?>
    <div class="card" data-contestant="<?= $contestant['id'] ?>">
        <h3><?= htmlspecialchars($contestant['name']) ?></h3>
        <p>โรงเรียน: <?= htmlspecialchars($contestant['school']) ?></p>
        <p>เบอร์โทร: <?= htmlspecialchars($contestant['phone']) ?></p>
        <ul class="score-list">
        <?php foreach($criteria as $c): 
            $score_val = isset($scores[$contestant['id']][$c['id']]) ? $scores[$contestant['id']][$c['id']] : 0;
            $percent = $c['score']>0 ? ($score_val/$c['score'])*100 : 0;
            if($percent < 50) $color = '#e74c3c';
            elseif($percent < 80) $color = '#f1c40f';
            else $color = '#2ecc71';
        ?>
            <li data-category="<?= $c['category_id'] ?>" data-criteria="<?= $c['id'] ?>" data-max="<?= $c['score'] ?>">
                <div class="score-label">
                    <span><?= htmlspecialchars($c['topic']) ?></span>
                    <span><?= $score_val ?>/<?= $c['score'] ?></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width:<?= $percent ?>%; background-color:<?= $color ?>;"></div>
                </div>
            </li>
        <?php endforeach; ?>
        </ul>
        <div class="total-score">
            <?php 
                $total = 0;
                $max_total = 0;
                foreach($criteria as $c){
                    $total += isset($scores[$contestant['id']][$c['id']]) ? $scores[$contestant['id']][$c['id']] : 0;
                    $max_total += $c['score'];
                }
                echo 'รวม: '.$total.'/'.$max_total;
            ?>
        </div>
    </div>
<?php endforeach; ?>
</div>

<script>
const contestantFilter = document.getElementById('contestantFilter');
const categoryFilter = document.getElementById('categoryFilter');
const cards = document.querySelectorAll('.card');

function filterCards(){
    const cVal = contestantFilter.value;
    const catVal = categoryFilter.value;

    cards.forEach(card=>{
        let showCard = true;
        if(cVal && card.dataset.contestant !== cVal) showCard = false;

        const scoreItems = card.querySelectorAll('li');
        scoreItems.forEach(li=>{
            if(catVal){
                li.style.display = (li.dataset.category === catVal) ? 'block' : 'none';
            }else{
                li.style.display = 'block';
            }
        });

        card.style.display = showCard ? 'block' : 'none';
    });
}

contestantFilter.addEventListener('change', filterCards);
categoryFilter.addEventListener('change', filterCards);

// initial animation
document.querySelectorAll('.progress-fill').forEach(el=>{
    let width = el.style.width;
    el.style.width = '0%';
    setTimeout(()=>{ el.style.width = width; }, 100);
});

// AJAX อัปเดตคะแนนทุก 5 วินาที
function updateScores(){
    fetch('get_scores.php')
    .then(res=>res.json())
    .then(data=>{
        cards.forEach(card=>{
            const cid = card.dataset.contestant;
            let total = 0;
            let maxTotal = 0;

            card.querySelectorAll('li').forEach(li=>{
                const critId = li.dataset.criteria;
                const maxScore = parseFloat(li.dataset.max);
                const scoreVal = data[cid] && data[cid][critId] ? parseFloat(data[cid][critId]) : 0;
                const percent = maxScore>0 ? (scoreVal/maxScore)*100 : 0;

                li.querySelector('span:last-child').textContent = scoreVal+'/'+maxScore;
                li.querySelector('.progress-fill').style.width = percent+'%';
                li.querySelector('.progress-fill').style.backgroundColor = 
                    percent<50 ? '#e74c3c' : (percent<80 ? '#f1c40f' : '#2ecc71');

                total += scoreVal;
                maxTotal += maxScore;
            });

            card.querySelector('.total-score').textContent = 'รวม: '+total+'/'+maxTotal;
        });
    });
}

// update ทุก 5 วินาที
setInterval(updateScores, 5000);
</script>

</body>
</html>

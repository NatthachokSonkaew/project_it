<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

require_once 'connectDB.php';

$register_msg = '';
if (isset($_POST['register_contestant'])) {
    $contestant_name   = trim($_POST['contestant_name'] ?? '');
    $contestant_school = trim($_POST['contestant_school'] ?? '');
    $contestant_phone  = trim($_POST['contestant_phone'] ?? '');
    $contestant_email  = trim($_POST['contestant_email'] ?? '');

    if ($contestant_name === '' || $contestant_school === '' || $contestant_phone === '' || $contestant_email === '') {
        $register_msg = 'กรุณากรอกข้อมูลให้ครบทุกช่อง';
    } 
    elseif (!preg_match('/^[0-9]{9,10}$/', $contestant_phone)) {
        $register_msg = 'เบอร์โทรไม่ถูกต้อง ต้องเป็นตัวเลข 9-10 หลัก';
    } 
    elseif (!filter_var($contestant_email, FILTER_VALIDATE_EMAIL)) {
        $register_msg = 'รูปแบบอีเมลไม่ถูกต้อง';
    } 
    else {
        $contact = $contestant_phone . " / " . $contestant_email;

        $stmt = $conn->prepare("INSERT INTO contestants (user_id, name, school, phone, email, contact) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $_SESSION['user_id'], $contestant_name, $contestant_school, $contestant_phone, $contestant_email, $contact);

        if ($stmt->execute()) {
            // สมัครสำเร็จ → กลับไปหน้า index.php
            $stmt->close();
            header('Location: index.php');
            exit;
        } else {
            $register_msg = 'เกิดข้อผิดพลาดในการสมัคร กรุณาลองใหม่อีกครั้ง';
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>สมัครเข้าแข่งขัน</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
<style>
body {
    font-family:'Sarabun',sans-serif;
    background: linear-gradient(135deg, #e6f2ff, #fff8e6);
    margin:0; padding:0;
    display:flex; justify-content:center; align-items:center; min-height:100vh;
}
h1 {
    text-align:center; font-size:32px; color:#006699; margin-bottom:20px; font-weight:bold;
}
.register-form {
    width:100%; max-width:500px; padding:40px; 
    background: rgba(255,248,230,0.7);
    border-radius:20px; box-shadow:0 8px 32px rgba(0,0,0,0.15);
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    border:1px solid rgba(255,255,255,0.3);
}
.input-container {
    position: relative; margin-bottom:25px;
}
.input-container input {
    width:100%; padding:14px 40px 14px 14px; font-size:16px; border-radius:12px; 
    border:2px solid #ccc; background: rgba(240,248,255,0.6); transition:0.4s;
}
.input-container input:focus {
    outline:none; border-color:#3399cc; background: rgba(224,247,255,0.8); box-shadow:0 0 8px rgba(51,153,204,0.3);
}
.input-container label {
    position:absolute; top:14px; left:14px; color:#999; font-size:16px; pointer-events:none;
    transition:0.3s ease all;
    background: rgba(255,248,230,0.7); padding:0 5px;
}
.input-container input:focus + label,
.input-container input:not(:placeholder-shown) + label {
    top:-10px; left:12px; font-size:13px; color:#3399cc;
}
.input-container .icon {
    position:absolute; right:12px; top:50%; transform:translateY(-50%) scale(0); font-size:18px;
    transition: transform 0.3s ease, opacity 0.3s ease; opacity:0;
}
.input-container.valid input { border-color:green; background: rgba(224,247,255,0.8); }
.input-container.valid .icon.valid { opacity:1; transform:translateY(-50%) scale(1); color:green; }
.input-container.invalid input { border-color:red; background: rgba(255,230,230,0.8); }
.input-container.invalid .icon.invalid { opacity:1; transform:translateY(-50%) scale(1); color:red; }
.register-form button {
    width:100%; padding:14px; font-size:18px; border:none; border-radius:12px;
    background: rgba(51,153,204,0.7); color:white; cursor:pointer;
    transition: 0.3s; box-shadow:0 4px 15px rgba(0,0,0,0.2);
}
.register-form button:hover {
    background: rgba(0,115,179,0.8); transform:translateY(-2px); box-shadow:0 6px 20px rgba(0,0,0,0.25);
}
.msg { margin-bottom:20px; padding:12px; border-radius:8px; font-weight:bold; color:white; text-align:center; font-size:16px; }
.msg.error { background-color:#f44336; }
.msg.success { background-color:#4caf50; }
small { display:block; margin-top:-12px; margin-bottom:12px; font-size:14px; color:red; }
@media (max-width:600px){ .register-form { padding:30px; } }
</style>
</head>
<body>

<div class="register-form">
<h1>สมัครเข้าแข่งขัน</h1>

<?php if ($register_msg): ?>
    <div class="msg <?= strpos($register_msg, 'เรียบร้อย') !== false ? 'success' : 'error' ?>">
        <?= htmlspecialchars($register_msg) ?>
    </div>
<?php endif; ?>

<form id="registerForm" method="post">
    <?php 
    $fields = [
        ['id'=>'contestant_name','label'=>'ชื่อผู้เข้าแข่งขัน','type'=>'text'],
        ['id'=>'contestant_school','label'=>'โรงเรียน','type'=>'text'],
        ['id'=>'contestant_phone','label'=>'เบอร์โทรศัพท์','type'=>'tel','placeholder'=>'ตัวเลข 9-10 หลัก'],
        ['id'=>'contestant_email','label'=>'อีเมล','type'=>'email','placeholder'=>'example@email.com']
    ];
    foreach($fields as $f): 
    ?>
    <div class="input-container" id="<?= $f['id'] ?>Container">
        <input type="<?= $f['type'] ?>" id="<?= $f['id'] ?>" name="<?= $f['id'] ?>" placeholder=" " required>
        <label for="<?= $f['id'] ?>"><?= $f['label'] ?></label>
        <span class="icon valid">✓</span>
        <span class="icon invalid">✗</span>
    </div>
    <small id="<?= $f['id'] ?>Error" style="display:none;">กรอก<?= $f['label'] ?>ไม่ถูกต้อง</small>
    <?php endforeach; ?>
    <button type="submit" name="register_contestant">สมัครเข้าแข่งขัน</button>
</form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const fields = [
        {input: 'contestant_name', container:'contestant_nameContainer', error:'contestant_nameError', validate: v => v.trim() !== ''},
        {input: 'contestant_school', container:'contestant_schoolContainer', error:'contestant_schoolError', validate: v => v.trim() !== ''},
        {input: 'contestant_phone', container:'contestant_phoneContainer', error:'contestant_phoneError', validate: v => /^[0-9]{9,10}$/.test(v.trim())},
        {input: 'contestant_email', container:'contestant_emailContainer', error:'contestant_emailError', validate: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim())},
    ];

    fields.forEach(f => {
        const inputEl = document.getElementById(f.input);
        const containerEl = document.getElementById(f.container);
        const errorEl = document.getElementById(f.error);

        inputEl.addEventListener('input', () => {
            if(f.validate(inputEl.value)){
                containerEl.classList.add('valid'); containerEl.classList.remove('invalid'); errorEl.style.display='none';
            } else {
                containerEl.classList.add('invalid'); containerEl.classList.remove('valid'); errorEl.style.display='block';
            }
        });
    });

    const form = document.getElementById('registerForm');
    form.addEventListener('submit', function(e){
        let valid = true;
        fields.forEach(f => {
            const inputEl = document.getElementById(f.input);
            const containerEl = document.getElementById(f.container);
            const errorEl = document.getElementById(f.error);
            if(!f.validate(inputEl.value)){
                valid=false; containerEl.classList.add('invalid'); containerEl.classList.remove('valid'); errorEl.style.display='block';
            }
        });
        if(!valid){ e.preventDefault(); alert('กรุณากรอกข้อมูลให้ถูกต้องก่อนสมัคร'); }
    });
});
</script>

</body>
</html>

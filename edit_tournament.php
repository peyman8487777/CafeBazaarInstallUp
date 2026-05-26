<?php
require_once "check_auth.php";
require_once "../database.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: tournaments.php");
    exit;
}

$id = intval($_GET['id']);

// دریافت اطلاعات تورنومنت
$sql = "SELECT * FROM tournaments WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: tournaments.php");
    exit;
}

$tournament = $result->fetch_assoc();
$error = '';

// اگر وضعیت خالی بود، پیش‌فرض inactive
if (empty($tournament['status'])) {
    $tournament['status'] = "inactive";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $fee = intval($_POST['fee']);
    $max_participants = intval($_POST['max_participants']);
    $status = $_POST['status'];
    $image_path = $tournament['image'];

    // آپلود تصویر جدید (اختیاری)
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            if (!is_dir('../assets/img/tournaments')) {
                mkdir('../assets/img/tournaments', 0777, true);
            }
            $new_filename = 'tournament_' . time() . '.' . $ext;
            $upload_path = '../assets/img/tournaments/' . $new_filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_path = 'assets/img/tournaments/' . $new_filename;
            }
        }
    }

    // ولیدیشن
    if (!$name) {
        $error = "نام تورنومنت الزامی است!";
    } elseif (!$start_date || !$end_date) {
        $error = "📅 تاریخ شروع و پایان الزامی است!";
    } elseif ($max_participants < 1) {
        $error = "حداقل ظرفیت باید 1 نفر باشد!";
    }

    // ذخیره تغییرات
    if (!$error) {
        $stmt = $conn->prepare("UPDATE tournaments 
            SET name=?, description=?, start_date=?, end_date=?, fee=?, max_participants=?, status=?, image=? 
            WHERE id=?");
        $stmt->bind_param("ssssdiisi", $name, $description, $start_date, $end_date, $fee, $max_participants, $status, $image_path, $id);

        if ($stmt->execute()) {
            header("Location: tournaments.php?msg=updated");
            exit;
        } else {
            $error = "خطا در بروزرسانی تورنومنت: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<title>✏️ ویرایش تورنومنت</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
<link rel="stylesheet" href="../assets/fontiran.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/css/persian-datepicker.min.css">
<style>
html, body {
    height: 100%; margin: 0; display: flex; flex-direction: column;
}
body {
    font-family: IRANSansX;
    direction: rtl;
    background: url('../assets/img/bg.jpg') no-repeat center center fixed;
    background-size: cover;
    color: #fff;
}
header.admin-header {background: rgba(20,20,20,0.85); backdrop-filter: blur(12px); display: flex; justify-content: space-between; align-items: center; padding: 15px 25px; box-shadow: 0 0 15px rgba(138,43,255,0.6);}
header .logo {font-size: 1.5rem; font-weight: bold;}
header nav a {color:white; margin:0 10px; text-decoration:none; font-weight: bold;}
header nav a:hover {color:#8a2bff;}
main {flex: 1; padding:20px;}
.glass-card {background: rgba(20,20,20,0.75); border-radius:15px; padding:20px; backdrop-filter: blur(12px); box-shadow:0 0 15px rgba(138,43,255,0.5);}
.form-control, .form-select {background: rgba(255,255,255,0.08); border:1px solid rgba(138,43,255,0.4); color:#fff;}
.preview-image {max-width:200px; border-radius:10px; margin-top:10px; border:2px solid #8a2bff;}
footer.admin-footer {background: rgba(20,20,20,0.85); padding:15px; text-align:center; color:rgba(255,255,255,0.7); backdrop-filter: blur(12px); box-shadow:0 0 10px rgba(138,43,255,0.4);}
footer.admin-footer a {color:#8a2bff;}
</style>
</head>
<body>

<header class="admin-header">
    <div class="logo">🎮 گیم کلاب ققنوس</div>
    <nav>
        <a href="index.php">📊 داشبورد</a>
        <a href="users.php">👥 کاربران</a>
        <a href="tournaments.php" style="color:#8a2bff;">🏆 تورنومنت‌ها</a>
        <a href="logout.php">🚪 خروج</a>
    </nav>
</header>

<main>
    <div class="container">
        <h2 class="text-center mb-4">✏️ ویرایش تورنومنت</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger text-center"><?= $error ?></div>
        <?php endif; ?>
        <div class="glass-card">
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">🏆 نام تورنومنت</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($tournament['name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">📝 توضیحات</label>
                <textarea name="description" class="form-control"><?= htmlspecialchars($tournament['description']) ?></textarea>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">📅 تاریخ شروع</label>
                    <input type="text" class="form-control persian-date" readonly data-target="start_date">
                    <input type="hidden" name="start_date" id="start_date" value="<?= $tournament['start_date'] ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">📅 تاریخ پایان</label>
                    <input type="text" class="form-control persian-date" readonly data-target="end_date">
                    <input type="hidden" name="end_date" id="end_date" value="<?= $tournament['end_date'] ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">💰 مبلغ ورودی</label>
                    <input type="number" name="fee" class="form-control" min="0" step="1000" value="<?= $tournament['fee'] ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">👥 ظرفیت</label>
                    <input type="number" name="max_participants" class="form-control" min="1" value="<?= $tournament['max_participants'] ?>">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">🎯 وضعیت</label>
                <select name="status" class="form-select">
                    <option value="active" <?= $tournament['status']=='active'?'selected':''; ?>>فعال</option>
                    <option value="inactive" <?= $tournament['status']=='inactive'?'selected':''; ?>>غیرفعال</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">🖼️ تصویر تورنومنت</label>
                <?php if ($tournament['image']): ?>
                    <img src="../<?= $tournament['image'] ?>" class="preview-image mb-2"><br>
                <?php endif; ?>
                <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(event)">
                <img id="imagePreview" class="preview-image" style="display:none;">
            </div>
            <button class="btn btn-primary w-100">💾 ذخیره تغییرات</button>
        </form>
        </div>
    </div>
</main>

<footer class="admin-footer">
    <p>© 2025 گیم کلاب ققنوس | طراحی و توسعه توسط تیم فنی</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-date@1.1.0/dist/persian-date.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/persian-datepicker@1.2.0/dist/js/persian-datepicker.min.js"></script>
<script>
$(document).ready(function(){
    $(".persian-date").each(function(){
        var $input = $(this);
        var targetId = $input.attr("data-target");
        var currentVal = $("#" + targetId).val(); // مقدار میلادی از hidden input

        var startUnix = null;

        if(currentVal && currentVal.trim() !== ""){
            // Parse the Gregorian date from database (format: YYYY-MM-DD HH:mm:ss)
            var gDate = new Date(currentVal);
            
            // Check if date is valid
            if (!isNaN(gDate.getTime())) {
                startUnix = gDate.getTime(); // به میلی‌ثانیه

                // Convert to Persian date and display
                var pDate = new persianDate(gDate);
                var pDateText = pDate.format('YYYY/MM/DD HH:mm');
                $input.val(pDateText);
            }
        }

        // راه‌اندازی تقویم با مقدار اولیه از دیتابیس
        $input.persianDatepicker({
            format: 'YYYY/MM/DD HH:mm',
            timePicker: { enabled: true },
            autoClose: true,
            persianDigit: false,
            startDate: startUnix ? startUnix : null,
            onSelect: function(unix) {
                var pDate = new persianDate(unix).toDate();
                var gDate = pDate.getFullYear() + '-' +
                            ('0'+(pDate.getMonth()+1)).slice(-2) + '-' +
                            ('0'+pDate.getDate()).slice(-2) + ' ' +
                            ('0'+pDate.getHours()).slice(-2) + ':' +
                            ('0'+pDate.getMinutes()).slice(-2) + ':00';
                $("#" + targetId).val(gDate);
            }
        });
    });

    // ولیدیشن سمت کلاینت
    $("form").on("submit", function(e){
        if(!$("#start_date").val() || !$("#end_date").val()){
            alert("📅 لطفاً تاریخ شروع و پایان را انتخاب کنید.");
            e.preventDefault();
        }
    });
});

function previewImage(event){
    var reader = new FileReader();
    reader.onload = function(){
        $("#imagePreview").attr("src", reader.result).show();
    }
    reader.readAsDataURL(event.target.files[0]);
}
</script>
</body>
</html>
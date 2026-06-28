<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// دریافت اطلاعات کاربر
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'توکن امنیتی نامعتبر است';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $name = clean_input($_POST['name']);
            $vin = clean_input($_POST['vin']);
            $plate = clean_input($_POST['plate']);
            
            try {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, vin = ?, plate_number = ? WHERE id = ?");
                $stmt->execute([$name, $vin, $plate, $user_id]);
                
                $_SESSION['user_name'] = $name;
                $success = 'اطلاعات با موفقیت به‌روزرسانی شد';
            } catch (PDOException $e) {
                $error = 'خطا در به‌روزرسانی اطلاعات';
            }
        } elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (!password_verify($current_password, $user['password_hash'])) {
                $error = 'رمز عبور فعلی اشتباه است';
            } elseif (strlen($new_password) < 6) {
                $error = 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد';
            } elseif ($new_password !== $confirm_password) {
                $error = 'رمز عبور جدید و تکرار آن مطابقت ندارند';
            } else {
                $password_hash = hashPassword($new_password);
                
                try {
                    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $stmt->execute([$password_hash, $user_id]);
                    $success = 'رمز عبور با موفقیت تغییر کرد';
                } catch (PDOException $e) {
                    $error = 'خطا در تغییر رمز عبور';
                }
            }
        } elseif ($action === 'update_security') {
            $security_q1 = clean_input($_POST['security_q1']);
            $security_a1 = clean_input($_POST['security_a1']);
            $security_q2 = clean_input($_POST['security_q2']);
            $security_a2 = clean_input($_POST['security_a2']);
            
            if (empty($security_a1) || empty($security_a2)) {
                $error = 'پاسخ سوالات امنیتی الزامی است';
            } else {
                $a1_hash = hashPassword(strtolower(trim($security_a1)));
                $a2_hash = hashPassword(strtolower(trim($security_a2)));
                
                try {
                    $stmt = $pdo->prepare("UPDATE users SET security_q1 = ?, security_a1_hash = ?, security_q2 = ?, security_a2_hash = ? WHERE id = ?");
                    $stmt->execute([$security_q1, $a1_hash, $security_q2, $a2_hash, $user_id]);
                    $success = 'سوالات امنیتی با موفقیت به‌روزرسانی شد';
                } catch (PDOException $e) {
                    $error = 'خطا در به‌روزرسانی سوالات امنیتی';
                }
            }
        }
        
        // به‌روزرسانی اطلاعات کاربر
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }
}

$csrf_token = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-header">
    <h1>تنظیمات</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="settings-sections">
    <div class="settings-section">
        <h2>اطلاعات شخصی</h2>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="update_profile">
            
            <div class="form-group">
                <label for="name">نام و نام خانوادگی</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="phone">شماره موبایل</label>
                <input type="tel" id="phone" value="<?= htmlspecialchars($user['phone']) ?>" disabled>
                <small>شماره موبایل قابل تغییر نیست</small>
            </div>
            
            <div class="form-group">
                <label for="vin">شماره شاسی (VIN)</label>
                <input type="text" id="vin" name="vin" value="<?= htmlspecialchars($user['vin']) ?>" maxlength="17">
                <small>برای بازیابی رمز عبور لازم است</small>
            </div>
            
            <div class="form-group">
                <label for="plate">شماره پلاک</label>
                <input type="text" id="plate" name="plate" value="<?= htmlspecialchars($user['plate_number']) ?>">
                <small>برای بازیابی رمز عبور لازم است</small>
            </div>
            
            <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
        </form>
    </div>
    
    <div class="settings-section">
        <h2>تغییر رمز عبور</h2>
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="change_password">
            
            <div class="form-group">
                <label for="current_password">رمز عبور فعلی</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">رمز عبور جدید</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">تکرار رمز عبور جدید</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <button type="submit" class="btn btn-primary">تغییر رمز عبور</button>
        </form>
    </div>
    
    <div class="settings-section">
        <h2>سوالات امنیتی</h2>
        <p class="info-text">این سوالات برای بازیابی رمز عبور استفاده می‌شوند</p>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="action" value="update_security">
            
            <div class="form-group">
                <label for="security_q1">سوال امنیتی اول</label>
                <select id="security_q1" name="security_q1" required>
                    <option value="father_name" <?= $user['security_q1'] == 'father_name' ? 'selected' : '' ?>>نام پدر</option>
                    <option value="birth_city" <?= $user['security_q1'] == 'birth_city' ? 'selected' : '' ?>>شهر تولد</option>
                    <option value="first_car" <?= $user['security_q1'] == 'first_car' ? 'selected' : '' ?>>نام اولین خودرو</option>
                    <option value="mother_maiden" <?= $user['security_q1'] == 'mother_maiden' ? 'selected' : '' ?>>نام خانوادگی مادر</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="security_a1">پاسخ سوال اول</label>
                <input type="text" id="security_a1" name="security_a1" required>
            </div>
            
            <div class="form-group">
                <label for="security_q2">سوال امنیتی دوم</label>
                <select id="security_q2" name="security_q2" required>
                    <option value="father_name" <?= $user['security_q2'] == 'father_name' ? 'selected' : '' ?>>نام پدر</option>
                    <option value="birth_city" <?= $user['security_q2'] == 'birth_city' ? 'selected' : '' ?>>شهر تولد</option>
                    <option value="first_car" <?= $user['security_q2'] == 'first_car' ? 'selected' : '' ?>>نام اولین خودرو</option>
                    <option value="mother_maiden" <?= $user['security_q2'] == 'mother_maiden' ? 'selected' : '' ?>>نام خانوادگی مادر</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="security_a2">پاسخ سوال دوم</label>
                <input type="text" id="security_a2" name="security_a2" required>
            </div>
            
            <button type="submit" class="btn btn-primary">ذخیره سوالات امنیتی</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
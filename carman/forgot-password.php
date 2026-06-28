<?php
require_once 'config/database.php';
require_once 'config/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';
$step = 'verify';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'توکن امنیتی نامعتبر است';
    } else {
        if (isset($_POST['verify'])) {
            $phone = clean_input($_POST['phone']);
            $vin = clean_input($_POST['vin']);
            $plate = clean_input($_POST['plate']);
            $security_a1 = clean_input($_POST['security_a1']);
            $security_a2 = clean_input($_POST['security_a2']);
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ? AND vin = ? AND plate_number = ?");
            $stmt->execute([$phone, $vin, $plate]);
            $user = $stmt->fetch();
            
            if ($user) {
                $a1_valid = password_verify(strtolower(trim($security_a1)), $user['security_a1_hash']);
                $a2_valid = password_verify(strtolower(trim($security_a2)), $user['security_a2_hash']);
                
                if ($a1_valid && $a2_valid) {
                    $_SESSION['reset_user_id'] = $user['id'];
                    $step = 'reset';
                } else {
                    $error = 'اطلاعات وارد شده صحیح نیست';
                }
            } else {
                $error = 'اطلاعات وارد شده صحیح نیست';
            }
        } elseif (isset($_POST['reset'])) {
            if (!isset($_SESSION['reset_user_id'])) {
                redirect('forgot-password.php');
            }
            
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (strlen($new_password) < 6) {
                $error = 'رمز عبور باید حداقل ۶ کاراکتر باشد';
            } elseif ($new_password !== $confirm_password) {
                $error = 'رمز عبور و تکرار آن مطابقت ندارند';
            } else {
                $password_hash = hashPassword($new_password);
                
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?");
                $stmt->execute([$password_hash, $_SESSION['reset_user_id']]);
                
                unset($_SESSION['reset_user_id']);
                
                $success = 'رمز عبور با موفقیت تغییر کرد. اکنون می‌توانید وارد شوید.';
                $step = 'done';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بازیابی رمز عبور - کارمن</title>
    <link rel="icon" type="image/svg+xml" href="assets/icons/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-page">
    <canvas id="particles-canvas"></canvas>
    
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                    <img src="assets/icons/logo.svg" alt="کارمن" class="auth-logo">
                <h1>بازیابی رمز عبور</h1>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($step === 'verify'): ?>
            <form method="POST" action="" data-validate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="verify" value="1">
                
                <p class="info-text">لطفاً اطلاعات زیر را وارد کنید تا هویت شما تایید شود:</p>
                
                <div class="form-group">
                    <label for="phone">شماره موبایل</label>
                    <input type="tel" id="phone" name="phone" required pattern="09[0-9]{9}" maxlength="11">
                </div>
                
                <div class="form-group">
                    <label for="vin">شماره شاسی (VIN)</label>
                    <input type="text" id="vin" name="vin" required maxlength="17">
                </div>
                
                <div class="form-group">
                    <label for="plate">شماره پلاک</label>
                    <input type="text" id="plate" name="plate" required>
                </div>
                
                <div class="form-group">
                    <label for="security_a1">پاسخ سوال امنیتی اول</label>
                    <input type="text" id="security_a1" name="security_a1" required>
                </div>
                
                <div class="form-group">
                    <label for="security_a2">پاسخ سوال امنیتی دوم</label>
                    <input type="text" id="security_a2" name="security_a2" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">تایید اطلاعات</button>
            </form>
            
            <?php elseif ($step === 'reset'): ?>
            <form method="POST" action="" data-validate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="reset" value="1">
                
                <div class="form-group">
                    <label for="new_password">رمز عبور جدید</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">تکرار رمز عبور جدید</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">تغییر رمز عبور</button>
            </form>
            
            <?php else: ?>
            <div class="success-message">
                <p><?= $success ?></p>
                <a href="login.php" class="btn btn-primary btn-block">ورود به حساب</a>
            </div>
            <?php endif; ?>
            
            <div class="auth-footer">
                <a href="login.php">بازگشت به صفحه ورود</a>
            </div>
        </div>
    </div>
    
    <script src="assets/js/particles.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
<?php
require_once 'config/database.php';
require_once 'config/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean_input($_POST['phone']);
    $password = $_POST['password'];
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'توکن امنیتی نامعتبر است';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();
        
        if ($user) {
            // بررسی قفل بودن حساب
            if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $error = 'حساب شما به دلیل تلاش‌های ناموفق قفل شده است. لطفاً بعداً تلاش کنید.';
            } elseif (verifyPassword($password, $user['password_hash'])) {
                // ورود موفق
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_phone'] = $user['phone'];
                
                // به‌روزرسانی آخرین ورود
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW(), last_login_ip = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?");
                $stmt->execute([$_SERVER['REMOTE_ADDR'], $user['id']]);
                
                // ثبت در لاگ
                logActivity($pdo, $user['id'], 'login');
                
                redirect('index.php');
            } else {
                // رمز اشتباه
                $attempts = $user['failed_login_attempts'] + 1;
                $locked_until = null;
                
                if ($attempts >= 5) {
                    $locked_until = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                }
                
                $stmt = $pdo->prepare("UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?");
                $stmt->execute([$attempts, $locked_until, $user['id']]);
                
                $error = 'شماره موبایل یا رمز عبور اشتباه است';
            }
        } else {
            $error = 'شماره موبایل یا رمز عبور اشتباه است';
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
    <title>ورود - کارمن</title>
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
                <h1>کارمن</h1>
                <p>مدیریت هوشمند خودرو</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" data-validate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-group">
                    <label for="phone">شماره موبایل</label>
                    <input type="tel" id="phone" name="phone" placeholder="09123456789" required pattern="09[0-9]{9}" maxlength="11">
                </div>
                
                <div class="form-group">
                    <label for="password">رمز عبور</label>
                    <input type="password" id="password" name="password" required minlength="6">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">ورود به حساب</button>
            </form>
            
            <div class="auth-footer">
                <a href="forgot-password.php">رمز عبور را فراموش کرده‌اید؟</a>
                <p>حساب کاربری ندارید؟ <a href="register.php">ثبت‌نام کنید</a></p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/particles.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
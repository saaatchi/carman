<?php
require_once 'config/database.php';
require_once 'config/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean_input($_POST['phone']);
    $name = clean_input($_POST['name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $security_q1 = clean_input($_POST['security_q1']);
    $security_a1 = clean_input($_POST['security_a1']);
    $security_q2 = clean_input($_POST['security_q2']);
    $security_a2 = clean_input($_POST['security_a2']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'توکن امنیتی نامعتبر است';
    } elseif (!preg_match('/^09[0-9]{9}$/', $phone)) {
        $error = 'شماره موبایل نامعتبر است';
    } elseif (strlen($password) < 6) {
        $error = 'رمز عبور باید حداقل ۶ کاراکتر باشد';
    } elseif ($password !== $confirm_password) {
        $error = 'رمز عبور و تکرار آن مطابقت ندارند';
    } elseif (empty($security_a1) || empty($security_a2)) {
        $error = 'پاسخ سوالات امنیتی الزامی است';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
            $stmt->execute([$phone]);
            
            if ($stmt->fetch()) {
                $error = 'این شماره موبایل قبلاً ثبت شده است';
            } else {
                $password_hash = hashPassword($password);
                $a1_hash = hashPassword(strtolower(trim($security_a1)));
                $a2_hash = hashPassword(strtolower(trim($security_a2)));
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (phone, name, password_hash, security_q1, security_a1_hash, security_q2, security_a2_hash) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$phone, $name, $password_hash, $security_q1, $a1_hash, $security_q2, $a2_hash]);
                
                $user_id = $pdo->lastInsertId();
                
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_phone'] = $phone;
                
                logActivity($pdo, $user_id, 'register');
                
                redirect('index.php');
            }
        } catch (PDOException $e) {
            $error = 'خطا در ثبت‌نام. لطفاً دوباره تلاش کنید.';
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
    <title>ثبت‌نام - کارمن</title>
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

                <h1>ثبت‌نام در کارمن</h1>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" data-validate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                
                <div class="form-group">
                    <label for="name">نام و نام خانوادگی</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">شماره موبایل</label>
                    <input type="tel" id="phone" name="phone" placeholder="09123456789" required pattern="09[0-9]{9}" maxlength="11">
                </div>
                
                <div class="form-group">
                    <label for="password">رمز عبور</label>
                    <input type="password" id="password" name="password" required minlength="6">
                    <small>حداقل ۶ کاراکتر</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">تکرار رمز عبور</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <h3 class="section-title">سوالات امنیتی (برای بازیابی رمز عبور)</h3>
                
                <div class="form-group">
                    <label for="security_q1">سوال امنیتی اول</label>
                    <select id="security_q1" name="security_q1" required>
                        <option value="">انتخاب کنید...</option>
                        <option value="father_name">نام پدر</option>
                        <option value="birth_city">شهر تولد</option>
                        <option value="first_car">نام اولین خودرو</option>
                        <option value="mother_maiden">نام خانوادگی مادر</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="security_a1">پاسخ سوال اول</label>
                    <input type="text" id="security_a1" name="security_a1" required>
                </div>
                
                <div class="form-group">
                    <label for="security_q2">سوال امنیتی دوم</label>
                    <select id="security_q2" name="security_q2" required>
                        <option value="">انتخاب کنید...</option>
                        <option value="father_name">نام پدر</option>
                        <option value="birth_city">شهر تولد</option>
                        <option value="first_car">نام اولین خودرو</option>
                        <option value="mother_maiden">نام خانوادگی مادر</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="security_a2">پاسخ سوال دوم</label>
                    <input type="text" id="security_a2" name="security_a2" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">ثبت‌نام</button>
            </form>
            
            <div class="auth-footer">
                <p>قبلاً ثبت‌نام کرده‌اید؟ <a href="login.php">ورود به حساب</a></p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/particles.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
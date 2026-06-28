<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function clean_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function formatNumber($number) {
    return number_format($number, 0, ',', ',');
}

function formatDate($date) {
    if (empty($date)) return '-';
    return date('Y/m/d', strtotime($date));
}

function getCategoryName($category) {
    $names = [
        'fuel' => 'سوخت',
        'service' => 'سرویس دوره‌ای',
        'repair' => 'تعمیرات',
        'insurance' => 'بیمه',
        'tax' => 'عوارض و مالیات',
        'wash' => 'کارواش',
        'parking' => 'پارکینگ',
        'toll' => 'عوارض جاده‌ای',
        'other' => 'سایر'
    ];
    return $names[$category] ?? $category;
}

function logActivity($pdo, $user_id, $action, $entity_type = null, $entity_id = null) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, action, entity_type, entity_id, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $action,
            $entity_type,
            $entity_id,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        // لاگ خطا را نادیده بگیر
    }
}

function getCurrentTenant() {
    return [
        'name' => 'کارمن',
        'logo' => 'https://karavang.ir/wp-content/uploads/2025/10/Karavang-2025-Logo-WB.svg',
        'favicon' => 'https://karavang.ir/wp-content/uploads/2024/08/Karavang-Favicon-180.svg',
        'primary_color' => '#2E7D32',
        'secondary_color' => '#1565C0',
        'phone' => '021-12345678'
    ];
}


// تبدیل تاریخ میلادی به شمسی
function toJalali($gy, $gm, $gd) {
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * ((int)($days / 12053)));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $jy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + (int)($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

// تبدیل تاریخ شمسی به میلادی
function toGregorian($jy, $jm, $jd) {
    $jy += 1595;
    $days = -355668 + (365 * $jy) + (((int)($jy / 33)) * 8) + (int)((($jy % 33) + 3) / 4) + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
    $gy = 400 * ((int)($days / 146097));
    $days %= 146097;
    if ($days > 36524) {
        $gy += 100 * ((int)(--$days / 36524));
        $days %= 36524;
        if ($days >= 365) $days++;
    }
    $gy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $gy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    $gd = $days + 1;
    $sal_a = [0, 31, (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    for ($gm = 0; $gm < 13 && $gd > $sal_a[$gm]; $gm++) {
        $gd -= $sal_a[$gm];
    }
    return [$gy, $gm, $gd];
}

// فرمت تاریخ شمسی
function formatJalaliDate($date) {
    if (empty($date)) return '-';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    $g = getdate($timestamp);
    $j = toJalali($g['year'], $g['mon'], $g['mday']);
    return sprintf('%04d/%02d/%02d', $j[0], $j[1], $j[2]);
}

// فرمت تاریخ شمسی با روز هفته
function formatJalaliDateFull($date) {
    if (empty($date)) return '-';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    $g = getdate($timestamp);
    $j = toJalali($g['year'], $g['mon'], $g['mday']);
    
    $weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];
    $day_name = $weekdays[$g['wday']];
    
    return sprintf('%s %04d/%02d/%02d', $day_name, $j[0], $j[1], $j[2]);
}

// محاسبه عمر ماشین (تعداد روز)
function calculateCarAge($purchase_date) {
    if (empty($purchase_date)) return null;
    $purchase = new DateTime($purchase_date);
    $now = new DateTime();
    $interval = $now->diff($purchase);
    return $interval->days;
}

// فرمت قیمت با جداکننده هزارگان
function formatPrice($price) {
    if (empty($price)) return '۰';
    return number_format((float)$price, 0, '.', ',');
}

// تبدیل اعداد انگلیسی به فارسی
function toPersianNumber($string) {
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return str_replace($english, $persian, (string)$string);
}

// دریافت تعداد کل کاربران
function getTotalUsersCount($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

// دریافت تعداد کل خودروها
function getTotalVehiclesCount($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM vehicles");
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}
?>z
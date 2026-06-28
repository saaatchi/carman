<?php
// جلوگیری از اجرای مجدد
if (defined('DATABASE_LOADED')) {
    return;
}
define('DATABASE_LOADED', true);

// تنظیمات بهینه‌سازی عملکرد
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', 0); // در پروداکشن غیرفعال شود
ini_set('log_errors', 1);

// تنظیمات دیتابیس
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'karavang_carman');
if (!defined('DB_USER')) define('DB_USER', 'karavang_carman');
if (!defined('DB_PASS')) define('DB_PASS', 'vCyPEveBnKXgQQfsB43g');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// اتصال به دیتابیس با تنظیمات بهینه‌شده
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => true, // استفاده از اتصال پایدار برای بهبود عملکرد
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='STRICT_TRANS_TABLES'"
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("خطای اتصال به پایگاه داده");
}

// شروع Session با تنظیمات امنیتی و عملکردی
if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

// تابع کمکی برای کش کردن نتایج کوئری
function cacheQueryResult($pdo, $sql, $params = [], $ttl = 300) {
    static $cache = [];
    $cacheKey = md5($sql . serialize($params));
    
    if (isset($cache[$cacheKey]) && (time() - $cache[$cacheKey]['time']) < $ttl) {
        return $cache[$cacheKey]['data'];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cache[$cacheKey] = [
        'data' => $data,
        'time' => time()
    ];
    
    return $data;
}
?>
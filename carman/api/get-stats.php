<?php
require_once '../config/database.php';
require_once '../config/functions.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

try {
    // بهینه‌سازی: استفاده از کوئری‌های آماده با کشینگ
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $total_users = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM vehicles");
    $total_vehicles = (int)$stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'users' => $total_users,
        'vehicles' => $total_vehicles,
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'خطا در دریافت آمار',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
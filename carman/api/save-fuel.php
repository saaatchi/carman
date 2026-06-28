<?php
require_once '../config/database.php';
require_once '../config/functions.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (!verifyCSRFToken($csrf_token)) {
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$user_id = $_SESSION['user_id'];
$vehicle_id = (int)$_POST['vehicle_id'];

// بررسی مالکیت خودرو
$stmt = $pdo->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
$stmt->execute([$vehicle_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Vehicle not found']);
    exit;
}

$fuel_date = $_POST['fuel_date'];
$liters = (float)$_POST['liters'];
$cost = (int)$_POST['cost'];
$km_at_time = (int)$_POST['km_at_time'];
$fuel_type = $_POST['fuel_type'];
$additive = isset($_POST['additive']) ? 1 : 0;
$additive_cost = (int)$_POST['additive_cost'] ?? 0;
$station_name = clean_input($_POST['station_name'] ?? '');
$full_tank = isset($_POST['full_tank']) ? 1 : 0;

if (empty($fuel_date) || $liters <= 0 || $cost <= 0 || $km_at_time <= 0) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO fuel_records (vehicle_id, fuel_date, liters, cost, km_at_time, fuel_type, additive, additive_cost, station_name, full_tank)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$vehicle_id, $fuel_date, $liters, $cost, $km_at_time, $fuel_type, $additive, $additive_cost, $station_name, $full_tank]);
    
    $fuel_id = $pdo->lastInsertId();
    logActivity($pdo, $user_id, 'fuel_add', 'fuel', $fuel_id);
    
    // به‌روزرسانی کارکرد خودرو
    $stmt = $pdo->prepare("UPDATE vehicles SET current_km = ? WHERE id = ? AND current_km < ?");
    $stmt->execute([$km_at_time, $vehicle_id, $km_at_time]);
    
    echo json_encode(['success' => true, 'id' => $fuel_id]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
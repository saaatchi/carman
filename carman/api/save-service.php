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

$service_type = clean_input($_POST['service_type']);
$service_name = clean_input($_POST['service_name']);
$km_done = (int)$_POST['km_done'];
$km_next = (int)$_POST['km_next'];
$date_done = $_POST['date_done'];
$date_next = $_POST['date_next'] ?: null;
$parts_used = $_POST['parts_used'] ?? '{}';
$cost = (int)$_POST['cost'] ?: 0;
$vendor_name = clean_input($_POST['vendor_name'] ?? '');
$notes = clean_input($_POST['notes'] ?? '');

if (empty($service_type) || empty($service_name) || $km_done <= 0 || empty($date_done)) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO services (vehicle_id, service_type, service_name, km_done, km_next, date_done, date_next, parts_used, cost, vendor_name, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$vehicle_id, $service_type, $service_name, $km_done, $km_next, $date_done, $date_next, $parts_used, $cost, $vendor_name, $notes]);
    
    $service_id = $pdo->lastInsertId();
    logActivity($pdo, $user_id, 'service_add', 'service', $service_id);
    
    echo json_encode(['success' => true, 'id' => $service_id]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
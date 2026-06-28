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
$vehicle_id = (int)$_POST['vehicle_id'] ?? 0;

$brand = clean_input($_POST['brand']);
$model = clean_input($_POST['model']);
$year = (int)$_POST['year'];
$color = clean_input($_POST['color']);
$vin = clean_input($_POST['vin']);
$plate = clean_input($_POST['plate']);
$current_km = (int)$_POST['current_km'];
$purchase_date = $_POST['purchase_date'] ?: null;
$purchase_price = (int)$_POST['purchase_price'] ?: null;
$fuel_type = $_POST['fuel_type'];

if (empty($brand) || empty($model)) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    if ($vehicle_id > 0) {
        // بررسی مالکیت
        $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE id = ? AND user_id = ?");
        $stmt->execute([$vehicle_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Vehicle not found']);
            exit;
        }
        
        $stmt = $pdo->prepare("
            UPDATE vehicles SET brand = ?, model = ?, year = ?, color = ?, vin = ?, plate_number = ?, 
            current_km = ?, purchase_date = ?, purchase_price = ?, fuel_type = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$brand, $model, $year, $color, $vin, $plate, $current_km, $purchase_date, $purchase_price, $fuel_type, $vehicle_id, $user_id]);
        
        logActivity($pdo, $user_id, 'vehicle_update', 'vehicle', $vehicle_id);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO vehicles (user_id, brand, model, year, color, vin, plate_number, current_km, purchase_date, purchase_price, fuel_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $brand, $model, $year, $color, $vin, $plate, $current_km, $purchase_date, $purchase_price, $fuel_type]);
        
        $vehicle_id = $pdo->lastInsertId();
        logActivity($pdo, $user_id, 'vehicle_add', 'vehicle', $vehicle_id);
    }
    
    echo json_encode(['success' => true, 'id' => $vehicle_id]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
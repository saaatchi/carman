<?php
require_once '../config/database.php';
require_once '../config/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'لطفاً وارد حساب کاربری شوید'], JSON_UNESCAPED_UNICODE);
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (!verifyCSRFToken($csrf_token)) {
    echo json_encode(['success' => false, 'error' => 'توکن امنیتی نامعتبر است'], JSON_UNESCAPED_UNICODE);
    exit;
}

$user_id = $_SESSION['user_id'];
$vehicle_id = (int)$_POST['vehicle_id'];

// بررسی مالکیت خودرو
$stmt = $pdo->prepare("SELECT id, current_km FROM vehicles WHERE id = ? AND user_id = ?");
$stmt->execute([$vehicle_id, $user_id]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    echo json_encode(['success' => false, 'error' => 'خودرو یافت نشد'], JSON_UNESCAPED_UNICODE);
    exit;
}

$category = $_POST['category'] ?? '';
$subcategory = clean_input($_POST['subcategory'] ?? '');
$amount = (int)$_POST['amount'];
$description = clean_input($_POST['description'] ?? '');
$expense_date = $_POST['expense_date'] ?? '';
$km_at_time = (int)$_POST['km_at_time'] ?: null;
$vendor_name = clean_input($_POST['vendor_name'] ?? '');
$invoice_number = clean_input($_POST['invoice_number'] ?? '');

if (empty($category) || $amount <= 0 || empty($expense_date)) {
    echo json_encode(['success' => false, 'error' => 'فیلدهای الزامی را پر کنید'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO expenses (vehicle_id, category, subcategory, amount, description, expense_date, km_at_time, vendor_name, invoice_number)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$vehicle_id, $category, $subcategory, $amount, $description, $expense_date, $km_at_time, $vendor_name, $invoice_number]);
    
    $expense_id = $pdo->lastInsertId();
    
    // به‌روزرسانی کارکرد خودرو
    if ($km_at_time && $km_at_time > $vehicle['current_km']) {
        $stmt = $pdo->prepare("UPDATE vehicles SET current_km = ? WHERE id = ?");
        $stmt->execute([$km_at_time, $vehicle_id]);
    }
    
    logActivity($pdo, $user_id, 'expense_add', 'expense', $expense_id);
    
    echo json_encode([
        'success' => true, 
        'id' => $expense_id,
        'message' => 'هزینه با موفقیت ثبت شد'
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'خطا در ثبت هزینه: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

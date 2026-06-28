<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$vehicle_id = (int)$_GET['vehicle_id'] ?? 0;

// دریافت خودروهای کاربر
$stmt = $pdo->prepare("SELECT id, brand, model, plate_number, current_km FROM vehicles WHERE user_id = ?");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll();

if (count($vehicles) == 0) {
    redirect('vehicle-add.php');
}

if ($vehicle_id == 0) {
    $vehicle_id = $vehicles[0]['id'];
}

// بررسی مالکیت
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND user_id = ?");
$stmt->execute([$vehicle_id, $user_id]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    redirect('index.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'توکن امنیتی نامعتبر است';
    } else {
        $service_type = $_POST['service_type'];
        $service_name = clean_input($_POST['service_name']);
        $km_done = (int)$_POST['km_done'];
        $km_next = (int)$_POST['km_next'];
        $date_done = $_POST['date_done'];
        $cost = (int)$_POST['cost'] ?: 0;
        $vendor_name = clean_input($_POST['vendor_name'] ?? '');
        $notes = clean_input($_POST['notes'] ?? '');
        
        if (empty($service_type) || empty($service_name) || $km_done <= 0 || empty($date_done)) {
            $error = 'لطفاً تمام فیلدهای الزامی را پر کنید';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO services (vehicle_id, service_type, service_name, km_done, km_next, date_done, cost, vendor_name, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$vehicle_id, $service_type, $service_name, $km_done, $km_next, $date_done, $cost, $vendor_name, $notes]);
                
                // به‌روزرسانی کارکرد خودرو
                if ($km_done > $vehicle['current_km']) {
                    $stmt = $pdo->prepare("UPDATE vehicles SET current_km = ? WHERE id = ?");
                    $stmt->execute([$km_done, $vehicle_id]);
                }
                
                logActivity($pdo, $user_id, 'service_add', 'service', $pdo->lastInsertId());
                
                $success = 'سرویس با موفقیت ثبت شد';
                $_POST = [];
            } catch (PDOException $e) {
                $error = 'خطا در ثبت سرویس. لطفاً دوباره تلاش کنید.';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-header">
    <h1>ثبت سرویس دوره‌ای</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="form-container">
    <form method="POST" action="" data-validate>
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        
        <div class="form-group">
            <label for="service_type">نوع سرویس *</label>
            <select id="service_type" name="service_type" required onchange="updateServiceName()">
                <option value="">انتخاب کنید...</option>
                <option value="oil_change">تعویض روغن</option>
                <option value="oil_filter">تعویض فیلتر روغن</option>
                <option value="air_filter">تعویض فیلتر هوا</option>
                <option value="cabin_filter">تعویض فیلتر اتاق</option>
                <option value="fuel_filter">تعویض صافی بنزین</option>
                <option value="spark_plug">تعویض شمع</option>
                <option value="battery">بازدید/تعویض باطری</option>
                <option value="brake_pad">تعویض لنت ترمز</option>
                <option value="tire_rotation">جابجایی لاستیک‌ها</option>
                <option value="transmission">بازدید گیربکس</option>
                <option value="differential">بازدید دیفرانسیل</option>
                <option value="steering">بازدید هیدرولیک فرمان</option>
                <option value="coolant">تعویض آب رادیاتور</option>
                <option value="timing_belt">تعویض تسمه تایم</option>
                <option value="other">سایر</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="service_name">نام سرویس *</label>
            <input type="text" id="service_name" name="service_name" required placeholder="مثال: تعویض روغن موتور Castrol 10W-40">
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="km_done">کارکرد فعلی (کیلومتر) *</label>
                <input type="number" id="km_done" name="km_done" required min="0" value="<?= $vehicle['current_km'] ?>">
            </div>
            
            <div class="form-group">
                <label for="km_next">کارکرد تعویض بعدی (کیلومتر) *</label>
                <input type="number" id="km_next" name="km_next" required min="0" value="<?= $vehicle['current_km'] + 5000 ?>">
                <small>معمولاً ۵۰۰۰ کیلومتر بعد از کارکرد فعلی</small>
            </div>
        </div>
        
        <div class="form-group">
            <label for="date_done">تاریخ انجام *</label>
            <input type="date" id="date_done" name="date_done" required value="<?= date('Y-m-d') ?>">
        </div>
        
        <div class="form-group">
            <label for="cost">هزینه (تومان)</label>
            <input type="number" id="cost" name="cost" min="0" step="1000">
        </div>
        
        <div class="form-group">
            <label for="vendor_name">نام تعمیرگاه</label>
            <input type="text" id="vendor_name" name="vendor_name">
        </div>
        
        <div class="form-group">
            <label for="notes">توضیحات</label>
            <textarea id="notes" name="notes" rows="3"></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ثبت سرویس</button>
            <a href="vehicle-detail.php?id=<?= $vehicle_id ?>" class="btn btn-secondary">انصراف</a>
        </div>
    </form>
</div>

<script>
function updateServiceName() {
    const type = document.getElementById('service_type').value;
    const nameField = document.getElementById('service_name');
    
    const names = {
        'oil_change': 'تعویض روغن موتور',
        'oil_filter': 'تعویض فیلتر روغن',
        'air_filter': 'تعویض فیلتر هوا',
        'cabin_filter': 'تعویض فیلتر اتاق',
        'fuel_filter': 'تعویض صافی بنزین',
        'spark_plug': 'تعویض شمع‌ها',
        'battery': 'بازدید و تعویض باطری',
        'brake_pad': 'تعویض لنت ترمز',
        'tire_rotation': 'جابجایی لاستیک‌ها',
        'transmission': 'بازدید گیربکس',
        'differential': 'بازدید دیفرانسیل',
        'steering': 'بازدید و تنظیم هیدرولیک فرمان',
        'coolant': 'تعویض آب رادیاتور',
        'timing_belt': 'تعویض تسمه تایم'
    };
    
    if (names[type]) {
        nameField.value = names[type];
    }
}
</script>

<?php include 'includes/footer.php'; ?>
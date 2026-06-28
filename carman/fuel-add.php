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
        $fuel_date = $_POST['fuel_date'];
        $liters = (float)$_POST['liters'];
        $cost = (int)$_POST['cost'];
        $km_at_time = (int)$_POST['km_at_time'];
        $fuel_type = $_POST['fuel_type'];
        $additive = isset($_POST['additive']) ? 1 : 0;
        $additive_cost = (int)$_POST['additive_cost'] ?? 0;
        $station_name = clean_input($_POST['station_name'] ?? '');
        
        if (empty($fuel_date) || $liters <= 0 || $cost <= 0 || $km_at_time <= 0) {
            $error = 'لطفاً تمام فیلدهای الزامی را پر کنید';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO fuel_records (vehicle_id, fuel_date, liters, cost, km_at_time, fuel_type, additive, additive_cost, station_name)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$vehicle_id, $fuel_date, $liters, $cost, $km_at_time, $fuel_type, $additive, $additive_cost, $station_name]);
                
                // به‌روزرسانی کارکرد خودرو
                if ($km_at_time > $vehicle['current_km']) {
                    $stmt = $pdo->prepare("UPDATE vehicles SET current_km = ? WHERE id = ?");
                    $stmt->execute([$km_at_time, $vehicle_id]);
                }
                
                logActivity($pdo, $user_id, 'fuel_add', 'fuel', $pdo->lastInsertId());
                
                $success = 'بنزین با موفقیت ثبت شد';
                $_POST = [];
            } catch (PDOException $e) {
                $error = 'خطا در ثبت بنزین. لطفاً دوباره تلاش کنید.';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-header">
    <h1>ثبت بنزین</h1>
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
        
        <div class="form-row">
            <div class="form-group">
                <label for="fuel_date">تاریخ *</label>
                <input type="date" id="fuel_date" name="fuel_date" required value="<?= date('Y-m-d') ?>">
            </div>
            
            <div class="form-group">
                <label for="km_at_time">کارکرد خودرو (کیلومتر) *</label>
                <input type="number" id="km_at_time" name="km_at_time" required min="0" value="<?= $vehicle['current_km'] ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="liters">مقدار بنزین (لیتر) *</label>
                <input type="number" id="liters" name="liters" required min="0" step="0.01">
            </div>
            
            <div class="form-group">
                <label for="cost">هزینه (تومان) *</label>
                <input type="number" id="cost" name="cost" required min="0" step="1000">
            </div>
        </div>
        
        <div class="form-group">
            <label for="fuel_type">نوع سوخت</label>
            <select id="fuel_type" name="fuel_type">
                <option value="gasoline">بنزین</option>
                <option value="diesel">گازوئیل</option>
                <option value="cng">CNG</option>
                <option value="lpg">LPG</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>
                <input type="checkbox" id="additive" name="additive" onchange="toggleAdditive()">
                مکمل سوخت استفاده شده
            </label>
        </div>
        
        <div class="form-group" id="additive_cost_group" style="display: none;">
            <label for="additive_cost">هزینه مکمل (تومان)</label>
            <input type="number" id="additive_cost" name="additive_cost" min="0" step="1000">
        </div>
        
        <div class="form-group">
            <label for="station_name">نام جایگاه سوخت</label>
            <input type="text" id="station_name" name="station_name">
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ثبت بنزین</button>
            <a href="vehicle-detail.php?id=<?= $vehicle_id ?>" class="btn btn-secondary">انصراف</a>
        </div>
    </form>
</div>

<script>
function toggleAdditive() {
    const checkbox = document.getElementById('additive');
    const costGroup = document.getElementById('additive_cost_group');
    costGroup.style.display = checkbox.checked ? 'block' : 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
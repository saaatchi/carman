<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$vehicle_id = (int)$_GET['vehicle_id'] ?? 0;

// دریافت خودروهای کاربر
$stmt = $pdo->prepare("SELECT id, brand, model, plate_number FROM vehicles WHERE user_id = ?");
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
        $category = $_POST['category'];
        $amount = (int)$_POST['amount'];
        $description = clean_input($_POST['description'] ?? '');
        $expense_date = $_POST['expense_date'];
        $km_at_time = (int)$_POST['km_at_time'] ?: null;
        $vendor_name = clean_input($_POST['vendor_name'] ?? '');
        
        if (empty($category) || $amount <= 0 || empty($expense_date)) {
            $error = 'لطفاً تمام فیلدهای الزامی را پر کنید';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO expenses (vehicle_id, category, amount, description, expense_date, km_at_time, vendor_name)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$vehicle_id, $category, $amount, $description, $expense_date, $km_at_time, $vendor_name]);
                
                // به‌روزرسانی کارکرد خودرو
                if ($km_at_time && $km_at_time > $vehicle['current_km']) {
                    $stmt = $pdo->prepare("UPDATE vehicles SET current_km = ? WHERE id = ?");
                    $stmt->execute([$km_at_time, $vehicle_id]);
                }
                
                logActivity($pdo, $user_id, 'expense_add', 'expense', $pdo->lastInsertId());
                
                $success = 'هزینه با موفقیت ثبت شد';
                
                // پاک کردن فرم
                $_POST = [];
            } catch (PDOException $e) {
                $error = 'خطا در ثبت هزینه. لطفاً دوباره تلاش کنید.';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-header">
    <h1>ثبت هزینه جدید</h1>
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
            <label for="vehicle_id">خودرو</label>
            <select id="vehicle_id" name="vehicle_id" required>
                <?php foreach ($vehicles as $v): ?>
                <option value="<?= $v['id'] ?>" <?= $v['id'] == $vehicle_id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($v['brand'] . ' ' . $v['model'] . ' - ' . $v['plate_number']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="category">دسته‌بندی هزینه *</label>
            <select id="category" name="category" required>
                <option value="">انتخاب کنید...</option>
                <option value="fuel">سوخت</option>
                <option value="service">سرویس دوره‌ای</option>
                <option value="repair">تعمیرات</option>
                <option value="insurance">بیمه</option>
                <option value="tax">عوارض و مالیات</option>
                <option value="wash">کارواش</option>
                <option value="parking">پارکینگ</option>
                <option value="toll">عوارض جاده‌ای</option>
                <option value="other">سایر</option>
            </select>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="amount">مبلغ (تومان) *</label>
                <input type="number" id="amount" name="amount" required min="0" step="1000">
            </div>
            
            <div class="form-group">
                <label for="expense_date">تاریخ *</label>
                <input type="date" id="expense_date" name="expense_date" required value="<?= date('Y-m-d') ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="km_at_time">کارکرد خودرو در زمان هزینه (کیلومتر)</label>
            <input type="number" id="km_at_time" name="km_at_time" min="0" value="<?= $vehicle['current_km'] ?>">
        </div>
        
        <div class="form-group">
            <label for="vendor_name">نام تعمیرگاه/فروشنده</label>
            <input type="text" id="vendor_name" name="vendor_name" placeholder="مثال: تعمیرگاه احمدی">
        </div>
        
        <div class="form-group">
            <label for="description">توضیحات</label>
            <textarea id="description" name="description" rows="3" placeholder="توضیحات اضافی..."></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ثبت هزینه</button>
            <a href="vehicle-detail.php?id=<?= $vehicle_id ?>" class="btn btn-secondary">انصراف</a>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
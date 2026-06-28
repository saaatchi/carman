<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'توکن امنیتی نامعتبر است';
    } else {
        $brand = clean_input($_POST['brand']);
        $model = clean_input($_POST['model']);
        $year = (int)$_POST['year'];
        $color = clean_input($_POST['color']);
        $vin = clean_input($_POST['vin']);
        $plate = clean_input($_POST['plate']);
        $current_km = (int)$_POST['current_km'];
        $purchase_date = $_POST['purchase_date'] ?: null;
        $purchase_price = (int)$_POST['purchase_price'] ?: null;
        $purchase_price = (int)str_replace(',', '', $_POST['purchase_price'] ?? 0);
        $fuel_type = $_POST['fuel_type'];
        
        if (empty($brand) || empty($model)) {
            $error = 'برند و مدل خودرو الزامی است';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO vehicles (user_id, brand, model, year, color, vin, plate_number, current_km, purchase_date, purchase_price, fuel_type)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user_id, $brand, $model, $year, $color, $vin, $plate, $current_km, $purchase_date, $purchase_price, $fuel_type]);
                
                $vehicle_id = $pdo->lastInsertId();
                logActivity($pdo, $user_id, 'vehicle_add', 'vehicle', $vehicle_id);
                
                redirect('vehicle-detail.php?id=' . $vehicle_id);
            } catch (PDOException $e) {
                $error = 'خطا در ثبت خودرو. لطفاً دوباره تلاش کنید.';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
include 'includes/header.php';
?>

<div class="page-header">
    <h1>افزودن خودرو جدید</h1>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="form-container">
    <form method="POST" action="" data-validate>
        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        
        <div class="form-row">
            <div class="form-group">
                <label for="brand">برند خودرو *</label>
                <select id="brand" name="brand" required>
                    <option value="">انتخاب کنید...</option>
                    <option value="ایران خودرو">ایران خودرو</option>
                    <option value="سایپا">سایپا</option>
                    <option value="مدیران خودرو">مدیران خودرو</option>
                    <option value="بهمن">بهمن</option>
                    <option value="پژو">پژو (فرانسه)</option>
                    <option value="رنو">رنو (فرانسه)</option>
                    <option value="هیوندای">هیوندای</option>
                    <option value="کیا">کیا</option>
                    <option value="تویوتا">تویوتا</option>
                    <option value="نیسان">نیسان</option>
                    <option value="بنز">مرسدس بنز</option>
                    <option value="بی ام و">بی ام و</option>
                    <option value="سایر">سایر</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="model">مدل خودرو *</label>
                <input type="text" id="model" name="model" required placeholder="مثال: 206، پراید، ساندرو">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="year">سال ساخت</label>
                <input type="number" id="year" name="year" min="1350" max="1405" value="1403">
            </div>
            
            <div class="form-group">
                <label for="color">رنگ</label>
                <input type="text" id="color" name="color" placeholder="مثال: سفید، نقره‌ای">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="vin">شماره شاسی (VIN)</label>
                <input type="text" id="vin" name="vin" maxlength="17" placeholder="17 کاراکتر">
                <small>برای بازیابی رمز عبور در آینده لازم است</small>
            </div>
            
            <div class="form-group">
                <label for="plate">شماره پلاک</label>
                <input type="text" id="plate" name="plate" placeholder="مثال: 12ب345 - 56">
                <small>برای بازیابی رمز عبور در آینده لازم است</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="current_km">کارکرد فعلی (کیلومتر)</label>
                <input type="number" id="current_km" name="current_km" min="0" value="0">
            </div>
            
            <div class="form-group">
                <label for="fuel_type">نوع سوخت</label>
                <select id="fuel_type" name="fuel_type">
                    <option value="gasoline">بنزین</option>
                    <option value="diesel">دیزل</option>
                    <option value="hybrid">هیبرید</option>
                    <option value="electric">برقی</option>
                    <option value="cng">CNG</option>
                    <option value="lpg">LPG</option>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="purchase_date">تاریخ خرید</label>
                <input type="date" id="purchase_date" name="purchase_date">
            </div>
            
            <div class="form-group">
                <label for="purchase_price">قیمت خرید (تومان)</label>
                <input type="number" id="purchase_price" name="purchase_price" min="0" step="1000000">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">ثبت خودرو</button>
            <a href="index.php" class="btn btn-secondary">انصراف</a>
        </div>
    </form>
</div>
<script>
// جداکننده هزارگان برای فیلدهای قیمت
function formatPriceInput(input) {
    let value = input.value.replace(/[^\d]/g, '');
    if (value) {
        input.value = Number(value).toLocaleString('en-US');
    }
}

// تبدیل تاریخ شمسی به میلادی برای ذخیره
function jalaliToGregorian(jy, jm, jd) {
    jy += 1595;
    let days = -355668 + (365 * jy) + Math.floor(jy / 33) * 8 + Math.floor(((jy % 33) + 3) / 4) + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
    let gy = 400 * Math.floor(days / 146097);
    days %= 146097;
    if (days > 36524) {
        gy += 100 * Math.floor(--days / 36524);
        days %= 36524;
        if (days >= 365) days++;
    }
    gy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
        gy += Math.floor((days - 1) / 365);
        days = (days - 1) % 365;
    }
    let gd = days + 1;
    const sal_a = [0, 31, ((gy % 4 == 0 && gy % 100 != 0) || (gy % 400 == 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    let gm = 0;
    for (gm = 0; gm < 13 && gd > sal_a[gm]; gm++) {
        gd -= sal_a[gm];
    }
    return `${gy}-${String(gm).padStart(2, '0')}-${String(gd).padStart(2, '0')}`;
}

// فرم ارسال
document.addEventListener('DOMContentLoaded', function() {
    const purchaseDateInput = document.getElementById('purchase_date_shamsi');
    const purchaseDateHidden = document.getElementById('purchase_date');
    const purchasePrice = document.getElementById('purchase_price');
    
    if (purchaseDateInput) {
        purchaseDateInput.addEventListener('change', function() {
            const parts = this.value.split('/');
            if (parts.length === 3) {
                const [jy, jm, jd] = parts.map(p => parseInt(p));
                purchaseDateHidden.value = jalaliToGregorian(jy, jm, jd);
            }
        });
    }
    
    if (purchasePrice) {
        purchasePrice.addEventListener('input', function() {
            formatPriceInput(this);
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
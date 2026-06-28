<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$vehicle_id = (int)($_GET['id'] ?? 0);

if ($vehicle_id <= 0) {
    redirect('index.php');
}

// دریافت اطلاعات خودرو
$stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND user_id = ?");
$stmt->execute([$vehicle_id, $user_id]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    redirect('index.php');
}

// بهینه‌سازی: دریافت تمام داده‌ها در یک کوئری ترکیبی
$stmt = $pdo->prepare("
    SELECT 
        v.*,
        COALESCE(SUM(CASE WHEN MONTH(e.expense_date) = MONTH(CURRENT_DATE()) AND YEAR(e.expense_date) = YEAR(CURRENT_DATE()) THEN e.amount ELSE 0 END), 0) as monthly_total,
        COALESCE(SUM(e.amount), 0) as total_expenses
    FROM vehicles v
    LEFT JOIN expenses e ON v.id = e.vehicle_id
    WHERE v.id = ? AND v.user_id = ?
    GROUP BY v.id
");
$stmt->execute([$vehicle_id, $user_id]);
$vehicle_data = $stmt->fetch();

$monthly_total = (float)$vehicle_data['monthly_total'];
$total_expenses = (float)$vehicle_data['total_expenses'];

// محاسبه عمر ماشین
$car_age_days = calculateCarAge($vehicle['purchase_date']);

// دریافت سرویس‌های پیش‌رو (بهینه‌شده)
$stmt = $pdo->prepare("
    SELECT * FROM services 
    WHERE vehicle_id = ? AND km_next <= ? + 1000
    ORDER BY km_next ASC 
    LIMIT 5
");
$stmt->execute([$vehicle_id, $vehicle['current_km']]);
$upcoming_services = $stmt->fetchAll();

// دریافت آخرین هزینه‌ها (با استفاده از ایندکس)
$stmt = $pdo->prepare("
    SELECT * FROM expenses 
    WHERE vehicle_id = ? 
    ORDER BY expense_date DESC 
    LIMIT 10
");
$stmt->execute([$vehicle_id]);
$recent_expenses = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h1><?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']) ?></h1>
    <span class="plate-badge"><?= htmlspecialchars($vehicle['plate_number']) ?></span>
</div>

<div class="vehicle-stats">
    <div class="stat-box">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
            <h3><?= toPersianNumber(formatNumber($vehicle['current_km'])) ?></h3>
            <p>کارکرد فعلی (کیلومتر)</p>
        </div>
    </div>
    
    <div class="stat-box">
        <div class="stat-icon">💰</div>
        <div class="stat-content">
            <h3><?= toPersianNumber(formatNumber($monthly_total)) ?></h3>
            <p>هزینه این ماه (تومان)</p>
        </div>
    </div>
    
    <div class="stat-box">
        <div class="stat-icon">💳</div>
        <div class="stat-content">
            <h3><?= toPersianNumber(formatNumber($total_expenses)) ?></h3>
            <p>کل هزینه‌ها (تومان)</p>
        </div>
    </div>
    
    <!-- کارت جدید: عمر ماشین -->
    <?php if ($car_age_days !== null): ?>
    <div class="stat-box">
        <div class="stat-icon">📅</div>
        <div class="stat-content">
            <h3><?= toPersianNumber($car_age_days) ?></h3>
            <p>روز در اختیار شما</p>
            <small style="color: var(--text-secondary); font-size: 0.75rem;">
                از تاریخ <?= toPersianNumber(formatJalaliDate($vehicle['purchase_date'])) ?>
            </small>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="quick-actions">
    <a href="expense-add.php?vehicle_id=<?= $vehicle_id ?>" class="action-btn">
        <span class="action-icon">💸</span>
        <span>ثبت هزینه</span>
    </a>
    <a href="service-add.php?vehicle_id=<?= $vehicle_id ?>" class="action-btn">
        <span class="action-icon">🔧</span>
        <span>ثبت سرویس</span>
    </a>
    <a href="fuel-add.php?vehicle_id=<?= $vehicle_id ?>" class="action-btn">
        <span class="action-icon">⛽</span>
        <span>ثبت بنزین</span>
    </a>
    <a href="reports.php?vehicle_id=<?= $vehicle_id ?>" class="action-btn">
        <span class="action-icon">📈</span>
        <span>گزارشات</span>
    </a>
</div>

<?php if (count($upcoming_services) > 0): ?>
<div class="section">
    <h2>سرویس‌های پیش‌رو</h2>
    <div class="services-list">
        <?php foreach ($upcoming_services as $service): ?>
        <div class="service-item">
            <div class="service-info">
                <h4><?= htmlspecialchars($service['service_name']) ?></h4>
                <p>کارکرد فعلی: <?= formatNumber($vehicle['current_km']) ?> کیلومتر</p>
                <p>کارکرد تعویض بعدی: <?= formatNumber($service['km_next']) ?> کیلومتر</p>
            </div>
            <div class="service-status">
                <?php 
                $remaining = $service['km_next'] - $vehicle['current_km'];
                if ($remaining <= 0): 
                ?>
                    <span class="badge badge-danger">نیاز به تعویض</span>
                <?php elseif ($remaining <= 500): ?>
                    <span class="badge badge-warning"><?= formatNumber($remaining) ?> کیلومتر مانده</span>
                <?php else: ?>
                    <span class="badge badge-success"><?= formatNumber($remaining) ?> کیلومتر مانده</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="section">
    <h2>آخرین هزینه‌ها</h2>
    <?php if (count($recent_expenses) > 0): ?>
    <div class="expenses-table">
        <table>
            <thead>
                <tr>
                    <th>تاریخ</th>
                    <th>دسته‌بندی</th>
                    <th>مبلغ (تومان)</th>
                    <th>کارکرد</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_expenses as $expense): ?>
                <tr>
                    <td><?= formatDate($expense['expense_date']) ?></td>
                    <td><?= getCategoryName($expense['category']) ?></td>
                    <td><?= formatNumber($expense['amount']) ?></td>
                    <td><?= $expense['km_at_time'] ? formatNumber($expense['km_at_time']) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <p>هنوز هزینه‌ای ثبت نشده است</p>
    </div>
    <?php endif; ?>
</div>

<div class="vehicle-actions-bottom">
    <a href="vehicle-edit.php?id=<?= $vehicle_id ?>" class="btn btn-secondary">ویرایش خودرو</a>
    <a href="index.php" class="btn btn-secondary">بازگشت به داشبورد</a>
</div>

<?php include 'includes/footer.php'; ?>
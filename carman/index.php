<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$tenant = getCurrentTenant();
$user_id = $_SESSION['user_id'];

// بهینه‌سازی: دریافت تمام داده‌ها در یک کوئری با استفاده از JOIN
$stmt = $pdo->prepare("
    SELECT 
        v.*,
        COALESCE(SUM(CASE WHEN MONTH(e.expense_date) = MONTH(CURRENT_DATE()) AND YEAR(e.expense_date) = YEAR(CURRENT_DATE()) THEN e.amount ELSE 0 END), 0) as monthly_expense
    FROM vehicles v
    LEFT JOIN expenses e ON v.id = e.vehicle_id
    WHERE v.user_id = ?
    GROUP BY v.id
    ORDER BY v.created_at DESC
");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll();

// محاسبه مجموع هزینه‌های ماه جاری
$totalMonthly = array_sum(array_column($vehicles, 'monthly_expense'));

include 'includes/header.php';
?>

<div class="dashboard">
    <div class="welcome-card">
        <h1>خوش آمدید، <?= htmlspecialchars($_SESSION['user_name']) ?></h1>
        <p>مدیریت هوشمند خودروهای شما</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🚗</div>
            <div class="stat-info">
                <h3><?= count($vehicles) ?></h3>
                <p>خودرو ثبت‌شده</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3><?= formatNumber($totalMonthly) ?> تومان</h3>
                <p>هزینه این ماه</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🔧</div>
            <div class="stat-info">
                <h3>۲</h3>
                <p>سرویس پیش‌رو</p>
            </div>
        </div>
    </div>

    <?php if (count($vehicles) > 0): ?>
    <div class="vehicles-section">
        <h2>خودروهای من</h2>
        <div class="vehicles-grid">
            <?php foreach ($vehicles as $vehicle): ?>
            <div class="vehicle-card">
                <div class="vehicle-header">
                    <h3><?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']) ?></h3>
                    <span class="plate"><?= htmlspecialchars($vehicle['plate_number']) ?></span>
                </div>
                <div class="vehicle-info">
                    <p>کارکرد: <?= formatNumber($vehicle['current_km']) ?> کیلومتر</p>
                    <p>سال ساخت: <?= $vehicle['year'] ?></p>
                </div>
                <div class="vehicle-actions">
                    <a href="vehicle-detail.php?id=<?= $vehicle['id'] ?>" class="btn btn-primary">مشاهده جزئیات</a>
                    <a href="expense-add.php?vehicle_id=<?= $vehicle['id'] ?>" class="btn btn-secondary">ثبت هزینه</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <p>هنوز خودرویی ثبت نکرده‌اید</p>
        <a href="vehicle-add.php" class="btn btn-primary">افزودن اولین خودرو</a>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
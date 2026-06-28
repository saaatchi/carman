<?php
require_once 'config/database.php';
require_once 'config/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// دریافت خودروهای کاربر
$stmt = $pdo->prepare("SELECT id, brand, model, plate_number FROM vehicles WHERE user_id = ?");
$stmt->execute([$user_id]);
$vehicles = $stmt->fetchAll();

if (count($vehicles) == 0) {
    redirect('vehicle-add.php');
}

// ✅ رفع خطا: بررسی vehicle_id
$vehicle_id = isset($_GET['vehicle_id']) ? (int)$_GET['vehicle_id'] : 0;

// اگر vehicle_id نامعتبر بود، اولین خودرو را انتخاب کن
if ($vehicle_id <= 0 || !in_array($vehicle_id, array_column($vehicles, 'id'))) {
    $vehicle_id = $vehicles[0]['id'];
}

// گزارش هزینه‌ها بر اساس دسته‌بندی
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) as total, COUNT(*) as count
    FROM expenses
    WHERE vehicle_id = ?
    GROUP BY category
    ORDER BY total DESC
");
$stmt->execute([$vehicle_id]);
$expenses_by_category = $stmt->fetchAll();

// گزارش ماهانه
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, SUM(amount) as total
    FROM expenses
    WHERE vehicle_id = ?
    GROUP BY month
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute([$vehicle_id]);
$monthly_expenses = $stmt->fetchAll();

// محاسبه مصرف سوخت
$stmt = $pdo->prepare("
    SELECT 
        MIN(km_at_time) as first_km,
        MAX(km_at_time) as last_km,
        SUM(liters) as total_liters,
        SUM(cost) as total_cost
    FROM fuel_records
    WHERE vehicle_id = ?
");
$stmt->execute([$vehicle_id]);
$fuel_stats = $stmt->fetch();

$fuel_consumption = 0;
if ($fuel_stats && $fuel_stats['last_km'] > $fuel_stats['first_km']) {
    $distance = $fuel_stats['last_km'] - $fuel_stats['first_km'];
    $fuel_consumption = ($fuel_stats['total_liters'] / $distance) * 100;
}

include 'includes/header.php';
?>

<div class="page-header">
    <h1>گزارشات</h1>
</div>

<div class="form-group">
    <label>انتخاب خودرو</label>
    <select id="vehicle_select" onchange="changeVehicle(this.value)">
        <?php foreach ($vehicles as $v): ?>
        <option value="<?= $v['id'] ?>" <?= $v['id'] == $vehicle_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($v['brand'] . ' ' . $v['model'] . ' - ' . $v['plate_number']) ?>
        </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">⛽</div>
        <div class="stat-info">
            <h3><?= toPersianNumber(number_format($fuel_consumption, 2)) ?> لیتر</h3>
            <p>مصرف سوخت (در ۱۰۰ کیلومتر)</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <h3><?= toPersianNumber(formatPrice($fuel_stats['total_cost'] ?? 0)) ?></h3>
            <p>کل هزینه سوخت (تومان)</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <h3><?= toPersianNumber(formatPrice($fuel_stats['total_liters'] ?? 0)) ?></h3>
            <p>کل بنزین مصرفی (لیتر)</p>
        </div>
    </div>
</div>

<div class="section">
    <h2>هزینه‌ها بر اساس دسته‌بندی</h2>
    <?php if (count($expenses_by_category) > 0): ?>
    <div class="chart-container">
        <table class="report-table">
            <thead>
                <tr>
                    <th>دسته‌بندی</th>
                    <th>تعداد</th>
                    <th>مجموع (تومان)</th>
                    <th>درصد</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_all = array_sum(array_column($expenses_by_category, 'total'));
                foreach ($expenses_by_category as $exp): 
                    $percentage = ($exp['total'] / $total_all) * 100;
                ?>
                <tr>
                    <td><?= getCategoryName($exp['category']) ?></td>
                    <td><?= toPersianNumber($exp['count']) ?></td>
                    <td><?= toPersianNumber(formatPrice($exp['total'])) ?></td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $percentage ?>%"></div>
                        </div>
                        <?= toPersianNumber(number_format($percentage, 1)) ?>٪
                    </td>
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

<div class="section">
    <h2>روند هزینه‌ها (۱۲ ماه اخیر)</h2>
    <?php if (count($monthly_expenses) > 0): ?>
    <div class="chart-container">
        <canvas id="monthlyChart"></canvas>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <p>داده‌ای برای نمایش وجود ندارد</p>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function changeVehicle(id) {
    window.location.href = 'reports.php?vehicle_id=' + id;
}

<?php if (count($monthly_expenses) > 0): ?>
const ctx = document.getElementById('monthlyChart').getContext('2d');
const monthlyData = <?= json_encode(array_reverse($monthly_expenses)) ?>;

// تبدیل تاریخ‌ها به شمسی
const labels = monthlyData.map(d => {
    const [y, m] = d.month.split('-');
    const j = toJalaliSimple(parseInt(y), parseInt(m), 1);
    return j[0] + '/' + String(j[1]).padStart(2, '0');
});

function toJalaliSimple(gy, gm, gd) {
    const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    const gy2 = (gm > 2) ? (gy + 1) : gy;
    let days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
    let jy = -1595 + (33 * Math.floor(days / 12053));
    days %= 12053;
    jy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
        jy += Math.floor((days - 1) / 365);
        days = (days - 1) % 365;
    }
    let jm, jd;
    if (days < 186) {
        jm = 1 + Math.floor(days / 31);
        jd = 1 + (days % 31);
    } else {
        jm = 7 + Math.floor((days - 186) / 30);
        jd = 1 + ((days - 186) % 30);
    }
    return [jy, jm, jd];
}

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'هزینه ماهانه (تومان)',
            data: monthlyData.map(d => d.total),
            borderColor: '#2E7D32',
            backgroundColor: 'rgba(46, 125, 50, 0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#fff', font: { family: 'Peyda' } } }
        },
        scales: {
            y: {
                ticks: { color: '#b0b0b0', font: { family: 'Peyda' } },
                grid: { color: 'rgba(255,255,255,0.1)' }
            },
            x: {
                ticks: { color: '#b0b0b0', font: { family: 'Peyda' } },
                grid: { color: 'rgba(255,255,255,0.1)' }
            }
        }
    }
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
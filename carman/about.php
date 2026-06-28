<?php
require_once 'config/database.php';
require_once 'config/functions.php';

// دریافت آمار
$total_users = getTotalUsersCount($pdo);
$total_vehicles = getTotalVehiclesCount($pdo);

// اگر کاربر لاگین کرده، header نمایش بده
$is_logged_in = isLoggedIn();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>درباره کارمن - همراه هوشمند خودروی شما</title>
    <link rel="icon" type="image/svg+xml" href="assets/icons/favicon.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .about-hero {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.3), rgba(21, 101, 192, 0.3));
            backdrop-filter: blur(20px);
            border-radius: 20px;
            margin-bottom: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .about-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #2E7D32, #1565C0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .about-hero .slogan {
            font-size: 1.5rem;
            color: var(--text-secondary);
            margin-bottom: 2rem;
        }
        
        .stats-showcase {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .stat-showcase {
            text-align: center;
            padding: 2rem;
            background: rgba(45, 45, 45, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .stat-showcase .number {
            font-size: 3rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-showcase .label {
            color: var(--text-secondary);
        }
        
        .live-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(76, 175, 80, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .live-dot {
            width: 10px;
            height: 10px;
            background: #4CAF50;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.2); }
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .feature-card {
            padding: 2rem;
            background: rgba(45, 45, 45, 0.5);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            background: rgba(45, 45, 45, 0.7);
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .feature-card h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .cta-section {
            text-align: center;
            padding: 3rem;
            background: linear-gradient(135deg, rgba(46, 125, 50, 0.4), rgba(21, 101, 192, 0.4));
            backdrop-filter: blur(20px);
            border-radius: 20px;
            margin-top: 3rem;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 2rem;
            color: var(--primary-color);
            text-decoration: none;
        }
    </style>
</head>
<body>
    <canvas id="global-particles-canvas"></canvas>
    
    <div class="main-content" style="max-width: 1200px; margin: 0 auto; padding: 2rem;">
        
        <div class="about-hero">
            <img src="assets/icons/logo.svg" alt="کارمن" style="width: 100px; margin-bottom: 2rem;">
            <h1>کارمن</h1>
            <p class="slogan">همراه هوشمند خودروی شما</p>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                کارمن یک پلتفرم هوشمند برای مدیریت هزینه‌ها، سرویس‌ها و عملکرد خودروی شماست.
                با کارمن، هیچ هزینه‌ای فراموش نمی‌شود و همیشه از وضعیت خودروی خود آگاه هستید.
            </p>
        </div>
        
        <!-- آمار زنده -->
        <div class="stats-showcase">
            <div class="stat-showcase">
                <div class="live-indicator">
                    <div class="live-dot"></div>
                    <span>زنده</span>
                </div>
                <div class="number" id="users-count"><?= toPersianNumber($total_users) ?></div>
                <div class="label">کاربر فعال</div>
            </div>
            
            <div class="stat-showcase">
                <div class="live-indicator">
                    <div class="live-dot"></div>
                    <span>زنده</span>
                </div>
                <div class="number" id="vehicles-count"><?= toPersianNumber($total_vehicles) ?></div>
                <div class="label">خودرو ثبت‌شده</div>
            </div>
            
            <div class="stat-showcase">
                <div class="number">۲۴/۷</div>
                <div class="label">دسترسی همیشگی</div>
            </div>
            
            <div class="stat-showcase">
                <div class="number">∞</div>
                <div class="label">امکانات نامحدود</div>
            </div>
        </div>
        
        <!-- ویژگی‌ها -->
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>مدیریت هزینه‌ها</h3>
                <p>تمام هزینه‌های خودرو از سوخت و سرویس تا تعمیرات و بیمه را ثبت و پیگیری کنید.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔧</div>
                <h3>یادآور سرویس‌ها</h3>
                <p>هرگز تعویض روغن، فیلترها و سرویس‌های دوره‌ای را فراموش نکنید.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">⛽</div>
                <h3>محاسبه مصرف سوخت</h3>
                <p>مصرف واقعی خودروی خود را محاسبه و با استانداردها مقایسه کنید.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>گزارشات تحلیلی</h3>
                <p>نمودارها و گزارش‌های کامل از هزینه‌ها و عملکرد خودرو.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🚗</div>
                <h3>چند خودرویی</h3>
                <p>مدیریت چندین خودرو در یک حساب کاربری با داشبوردهای جداگانه.</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>دسترسی از همه‌جا</h3>
                <p>به عنوان PWA روی موبایل نصب کنید یا از هر مرورگری استفاده کنید.</p>
            </div>
        </div>
        
        <!-- CTA -->
        <?php if (!$is_logged_in): ?>
        <div class="cta-section">
            <h2 style="margin-bottom: 1rem;">همین حالا شروع کنید</h2>
            <p style="margin-bottom: 2rem;">به جمع کاربران کارمن بپیوندید و مدیریت هوشمند خودروی خود را آغاز کنید.</p>
            <a href="register.php" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">ثبت‌نام رایگان</a>
            <a href="login.php" class="btn btn-secondary" style="padding: 1rem 2rem; font-size: 1.1rem; margin-right: 1rem;">ورود به حساب</a>
        </div>
        <?php else: ?>
        <div class="cta-section">
            <h2 style="margin-bottom: 1rem;">داشبورد شما</h2>
            <p style="margin-bottom: 2rem;">برای مدیریت خودروهای خود به داشبورد بروید.</p>
            <a href="index.php" class="btn btn-primary" style="padding: 1rem 2rem; font-size: 1.1rem;">ورود به داشبورد</a>
        </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 3rem;">
            <a href="index.php" class="back-link">← بازگشت به داشبورد</a>
        </div>
    </div>
    
    <footer class="footer">
        <p>© <?= date('Y') ?> کارمن | همراه هوشمند خودروی شما</p>
        <p style="font-size: 0.8rem; margin-top: 0.5rem; opacity: 0.6;">
            فونت: Peyda | منبع: bama.ir
        </p>
    </footer>
    
    <script src="assets/js/global-particles.js"></script>
    <script>
        // به‌روزرسانی آمار هر ۳۰ ثانیه (polling ساده)
        setInterval(async () => {
            try {
                const response = await fetch('api/get-stats.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('users-count').textContent = 
                        data.users.toLocaleString('fa-IR');
                    document.getElementById('vehicles-count').textContent = 
                        data.vehicles.toLocaleString('fa-IR');
                }
            } catch (error) {
                console.error('Error fetching stats:', error);
            }
        }, 30000);
    </script>
</body>
</html>
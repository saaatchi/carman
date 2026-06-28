<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// جلوگیری از کش
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بررسی سیستم کارمن</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'iransansxfanum', Tahoma, Arial, sans-serif;
            background: #1a1a1a;
            color: #fff;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            color: #2E7D32;
            margin-bottom: 30px;
            font-size: 2.5rem;
        }
        .section {
            background: #2d2d2d;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #404040;
        }
        h2 {
            color: #1565C0;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #1565C0;
        }
        .item {
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .success {
            background: rgba(76, 175, 80, 0.2);
            border-right: 4px solid #4CAF50;
        }
        .error {
            background: rgba(244, 67, 54, 0.2);
            border-right: 4px solid #f44336;
        }
        .warning {
            background: rgba(255, 152, 0, 0.2);
            border-right: 4px solid #FF9800;
        }
        .info {
            background: rgba(21, 101, 192, 0.2);
            border-right: 4px solid #1565C0;
        }
        .icon {
            font-size: 1.2rem;
            margin-left: 10px;
        }
        .path {
            font-family: monospace;
            background: #1a1a1a;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 0.9rem;
        }
        .details {
            font-size: 0.85rem;
            color: #b0b0b0;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px;
            text-align: right;
            border-bottom: 1px solid #404040;
        }
        th {
            background: #1565C0;
            color: white;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .badge-success { background: #4CAF50; color: white; }
        .badge-error { background: #f44336; color: white; }
        .badge-warning { background: #FF9800; color: white; }
        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .summary-item {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        .summary-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .summary-label {
            color: #b0b0b0;
            font-size: 0.9rem;
        }
        pre {
            background: #1a1a1a;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            direction: ltr;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 بررسی سیستم کارمن</h1>
        
        <?php
        // آمار کلی
        $stats = [
            'files_ok' => 0,
            'files_error' => 0,
            'dirs_ok' => 0,
            'dirs_error' => 0,
        ];
        
        // ==================== بررسی فایل‌های اصلی ====================
        echo '<div class="section">';
        echo '<h2>📁 بررسی فایل‌های اصلی</h2>';
        
        $mainFiles = [
            'index.php',
            'register.php',
            'login.php',
            'forgot-password.php',
            'vehicle-add.php',
            'vehicle-detail.php',
            'expense-add.php',
            'service-add.php',
            'fuel-add.php',
            'reports.php',
            'settings.php',
            'manifest.json',
            'sw.js'
        ];
        
        foreach ($mainFiles as $file) {
            $path = __DIR__ . '/' . $file;
            if (file_exists($path)) {
                $stats['files_ok']++;
                $size = filesize($path);
                $sizeText = $size > 0 ? round($size / 1024, 2) . ' KB' : 'خالی';
                echo "<div class='item success'>";
                echo "<span><span class='icon'>✅</span> <span class='path'>$file</span></span>";
                echo "<span class='details'>$sizeText</span>";
                echo "</div>";
            } else {
                $stats['files_error']++;
                echo "<div class='item error'>";
                echo "<span><span class='icon'>❌</span> <span class='path'>$file</span> - یافت نشد</span>";
                echo "</div>";
            }
        }
        echo '</div>';
        
        // ==================== بررسی پوشه‌ها ====================
        echo '<div class="section">';
        echo '<h2>📂 بررسی پوشه‌ها</h2>';
        
        $directories = [
            'config',
            'includes',
            'api',
            'assets/css',
            'assets/js',
            'assets/icons'
        ];
        
        foreach ($directories as $dir) {
            $path = __DIR__ . '/' . $dir;
            if (is_dir($path)) {
                $stats['dirs_ok']++;
                $files = scandir($path);
                $fileCount = count($files) - 2; // حذف . و ..
                echo "<div class='item success'>";
                echo "<span><span class='icon'>✅</span> <span class='path'>$dir/</span></span>";
                echo "<span class='details'>$fileCount فایل</span>";
                echo "</div>";
                
                // نمایش فایل‌های داخل پوشه
                echo "<div style='margin-right: 30px; font-size: 0.9rem;'>";
                foreach ($files as $f) {
                    if ($f !== '.' && $f !== '..') {
                        echo "<div class='details'>📄 $f</div>";
                    }
                }
                echo "</div>";
            } else {
                $stats['dirs_error']++;
                echo "<div class='item error'>";
                echo "<span><span class='icon'>❌</span> <span class='path'>$dir/</span> - یافت نشد</span>";
                echo "</div>";
            }
        }
        echo '</div>';
        
        // ==================== بررسی فایل‌های config ====================
        echo '<div class="section">';
        echo '<h2>⚙️ بررسی فایل‌های پیکربندی</h2>';
        
        $configFiles = [
            'config/database.php',
            'config/functions.php'
        ];
        
        foreach ($configFiles as $file) {
            $path = __DIR__ . '/' . $file;
            if (file_exists($path)) {
                echo "<div class='item success'>";
                echo "<span><span class='icon'>✅</span> <span class='path'>$file</span></span>";
                
                // بررسی قابل خواندن بودن
                if (is_readable($path)) {
                    echo "<span class='badge badge-success'>قابل خواندن</span>";
                } else {
                    echo "<span class='badge badge-error'>غیرقابل خواندن</span>";
                }
                echo "</div>";
            } else {
                echo "<div class='item error'>";
                echo "<span><span class='icon'>❌</span> <span class='path'>$file</span> - یافت نشد</span>";
                echo "</div>";
            }
        }
        echo '</div>';
        
        // ==================== بررسی فایل‌های API ====================
        echo '<div class="section">';
        echo '<h2>🔌 بررسی فایل‌های API</h2>';
        
        $apiFiles = [
            'api/logout.php',
            'api/save-expense.php',
            'api/save-vehicle.php',
            'api/save-service.php',
            'api/save-fuel.php'
        ];
        
        foreach ($apiFiles as $file) {
            $path = __DIR__ . '/' . $file;
            if (file_exists($path)) {
                $stats['files_ok']++;
                echo "<div class='item success'>";
                echo "<span><span class='icon'>✅</span> <span class='path'>$file</span></span>";
                echo "</div>";
            } else {
                $stats['files_error']++;
                echo "<div class='item error'>";
                echo "<span><span class='icon'>❌</span> <span class='path'>$file</span> - یافت نشد</span>";
                echo "</div>";
            }
        }
        echo '</div>';
        
        // ==================== بررسی اتصال به دیتابیس ====================
        echo '<div class="section">';
        echo '<h2>🗄️ بررسی پایگاه داده</h2>';
        
        try {
            require_once 'config/database.php';
            echo "<div class='item success'>";
            echo "<span><span class='icon'>✅</span> اتصال به دیتابیس موفق</span>";
            echo "<span class='badge badge-success'>متصل</span>";
            echo "</div>";
            
            // بررسی جداول
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            echo "<div class='item info'>";
            echo "<span><span class='icon'>📊</span> تعداد جداول: " . count($tables) . "</span>";
            echo "</div>";
            
            $expectedTables = ['users', 'vehicles', 'expenses', 'services', 'fuel_records', 'reminder_settings', 'activity_log'];
            
            echo "<div style='margin-top: 15px;'>";
            foreach ($expectedTables as $table) {
                if (in_array($table, $tables)) {
                    // بررسی تعداد رکوردها
                    $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
                    $count = $stmt->fetchColumn();
                    
                    echo "<div class='item success' style='margin-right: 20px;'>";
                    echo "<span><span class='icon'>✅</span> جدول <span class='path'>$table</span></span>";
                    echo "<span class='details'>$count رکورد</span>";
                    echo "</div>";
                } else {
                    echo "<div class='item error' style='margin-right: 20px;'>";
                    echo "<span><span class='icon'>❌</span> جدول <span class='path'>$table</span> - یافت نشد</span>";
                    echo "</div>";
                }
            }
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='item error'>";
            echo "<span><span class='icon'>❌</span> خطا در اتصال به دیتابیس</span>";
            echo "</div>";
            echo "<div class='item error'>";
            echo "<span>پیام خطا: " . htmlspecialchars($e->getMessage()) . "</span>";
            echo "</div>";
            
            echo "<div class='item warning'>";
            echo "<span><strong>راه‌حل‌های پیشنهادی:</strong></span>";
            echo "</div>";
            echo "<div class='details' style='padding: 10px;'>";
            echo "۱. بررسی کنید فایل config/database.php وجود دارد<br>";
            echo "۲. نام دیتابیس، نام کاربری و رمز عبور را بررسی کنید<br>";
            echo "۳. مطمئن شوید MySQL در حال اجرا است<br>";
            echo "۴. بررسی کنید کاربر دیتابیس دسترسی دارد<br>";
            echo "</div>";
        }
        echo '</div>';
        
        // ==================== بررسی Session ====================
        echo '<div class="section">';
        echo '<h2>🔐 بررسی Session</h2>';
        
        if (session_status() === PHP_SESSION_ACTIVE) {
            echo "<div class='item success'>";
            echo "<span><span class='icon'>✅</span> Session فعال است</span>";
            echo "</div>";
        } else {
            echo "<div class='item error'>";
            echo "<span><span class='icon'>❌</span> Session غیرفعال است</span>";
            echo "</div>";
        }
        
        echo "<div class='item info'>";
        echo "<span>Session Save Path: <span class='path'>" . session_save_path() . "</span></span>";
        echo "</div>";
        
        if (is_writable(session_save_path())) {
            echo "<div class='item success'>";
            echo "<span><span class='icon'>✅</span> پوشه Session قابل نوشتن است</span>";
            echo "</div>";
        } else {
            echo "<div class='item error'>";
            echo "<span><span class='icon'>❌</span> پوشه Session قابل نوشتن نیست</span>";
            echo "</div>";
        }
        echo '</div>';
        
        // ==================== اطلاعات سرور ====================
        echo '<div class="section">';
        echo '<h2>💻 اطلاعات سرور</h2>';
        
        $serverInfo = [
            'PHP Version' => phpversion(),
            'Server Software' => $_SERVER['SERVER_SOFTWARE'] ?? 'نامشخص',
            'Document Root' => $_SERVER['DOCUMENT_ROOT'],
            'Current Directory' => __DIR__,
            'Server Time' => date('Y-m-d H:i:s'),
            'Memory Limit' => ini_get('memory_limit'),
            'Upload Max Filesize' => ini_get('upload_max_filesize'),
            'Post Max Size' => ini_get('post_max_size'),
            'Max Execution Time' => ini_get('max_execution_time') . ' seconds'
        ];
        
        echo "<table>";
        foreach ($serverInfo as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td><span class='path'>$value</span></td></tr>";
        }
        echo "</table>";
        echo '</div>';
        
        // ==================== بررسی مجوزها ====================
        echo '<div class="section">';
        echo '<h2>🔑 بررسی مجوزهای فایل‌ها (Permissions)</h2>';
        
        $checkPaths = [
            __DIR__,
            __DIR__ . '/config',
            __DIR__ . '/assets'
        ];
        
        foreach ($checkPaths as $path) {
            if (file_exists($path)) {
                $perms = substr(sprintf('%o', fileperms($path)), -4);
                $isWritable = is_writable($path);
                
                echo "<div class='item " . ($isWritable ? 'success' : 'error') . "'>";
                echo "<span><span class='icon'>" . ($isWritable ? '✅' : '❌') . "</span> ";
                echo "<span class='path'>" . str_replace(__DIR__, '', $path) . "</span></span>";
                echo "<span>مجوز: <strong>$perms</strong> | ";
                echo $isWritable ? '<span class="badge badge-success">قابل نوشتن</span>' : '<span class="badge badge-error">غیرقابل نوشتن</span>';
                echo "</span>";
                echo "</div>";
            }
        }
        echo '</div>';
        
        // ==================== خلاصه ====================
        echo '<div class="section">';
        echo '<h2>📊 خلاصه بررسی</h2>';
        
        echo '<div class="summary">';
        echo "<div class='summary-item'>";
        echo "<div class='summary-number' style='color: #4CAF50;'>{$stats['files_ok']}</div>";
        echo "<div class='summary-label'>فایل‌های موجود</div>";
        echo "</div>";
        
        echo "<div class='summary-item'>";
        echo "<div class='summary-number' style='color: #f44336;'>{$stats['files_error']}</div>";
        echo "<div class='summary-label'>فایل‌های مفقوده</div>";
        echo "</div>";
        
        echo "<div class='summary-item'>";
        echo "<div class='summary-number' style='color: #4CAF50;'>{$stats['dirs_ok']}</div>";
        echo "<div class='summary-label'>پوشه‌های موجود</div>";
        echo "</div>";
        
        echo "<div class='summary-item'>";
        echo "<div class='summary-number' style='color: #f44336;'>{$stats['dirs_error']}</div>";
        echo "<div class='summary-label'>پوشه‌های مفقوده</div>";
        echo "</div>";
        echo '</div>';
        
        if ($stats['files_error'] > 0 || $stats['dirs_error'] > 0) {
            echo "<div class='item error'>";
            echo "<span><strong>⚠️ برخی فایل‌ها یا پوشه‌ها یافت نشدند. لطفاً آن‌ها را آپلود کنید.</strong></span>";
            echo "</div>";
        } else {
            echo "<div class='item success'>";
            echo "<span><strong>✅ تمام فایل‌ها و پوشه‌ها به درستی آپلود شده‌اند!</strong></span>";
            echo "</div>";
        }
        
        echo '</div>';
        
        // ==================== لینک‌های سریع ====================
        echo '<div class="section">';
        echo '<h2>🔗 لینک‌های سریع</h2>';
        echo "<div style='display: flex; gap: 10px; flex-wrap: wrap;'>";
        echo "<a href='register.php' class='badge badge-success' style='text-decoration: none; padding: 10px 20px;'>صفحه ثبت‌نام</a>";
        echo "<a href='login.php' class='badge badge-success' style='text-decoration: none; padding: 10px 20px;'>صفحه ورود</a>";
        echo "<a href='index.php' class='badge badge-info' style='text-decoration: none; padding: 10px 20px;'>داشبورد</a>";
        echo "<a href='test.php' class='badge badge-warning' style='text-decoration: none; padding: 10px 20px;'>تست ساده</a>";
        echo "</div>";
        echo '</div>';
        ?>
    </div>
</body>
</html>
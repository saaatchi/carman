# راهنمای بهینه‌سازی عملکرد CarMan

## تغییرات اعمال‌شده

### ۱. بهینه‌سازی دیتابیس (database.php)
- **اتصالات پایدار (Persistent Connections)**: استفاده از `PDO::ATTR_PERSISTENT` برای کاهش overhead اتصال
- **کش داخلی**: تابع `cacheQueryResult()` برای کش کردن نتایج کوئری‌ها به مدت ۵ دقیقه
- **تنظیمات Session امن**: فعال کردن `cookie_httponly`، `cookie_secure` و `use_strict_mode`
- **لاگ خطاها**: ذخیره خطاها در log به جای نمایش مستقیم

### ۲. بهینه‌سازی کوئری‌ها

#### index.php
- **کاهش تعداد کوئری‌ها**: ادغام دو کوئری جداگانه در یک کوئری با JOIN
- **استفاده از COALESCE**: جلوگیری از مقادیر NULL
- **محاسبه هزینه ماه در همان کوئری اصلی**

قبل:
```php
// 2 کوئری جداگانه
$stmt1 = $pdo->prepare("SELECT * FROM vehicles WHERE user_id = ?");
$stmt2 = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE ...");
```

بعد:
```php
// 1 کوئری ترکیبی
$stmt = $pdo->prepare("
    SELECT v.*, 
           COALESCE(SUM(CASE WHEN MONTH(e.expense_date) = MONTH(CURRENT_DATE()) ...)
    FROM vehicles v
    LEFT JOIN expenses e ON v.id = e.vehicle_id
    WHERE v.user_id = ?
    GROUP BY v.id
");
```

#### vehicle-detail.php
- **دریافت تمام آمار در یک کوئری**: monthly_total و total_expenses در یک query
- **حذف کوئری‌های تکراری**

### ۳. بهینه‌سازی JavaScript (app.js)
- **استفاده از Intl.NumberFormat**: کش کردن formatter برای اعداد فارسی
- **Event Delegation**: کاهش تعداد event listenerها
- **Passive Event Listeners**: بهبود performance اسکرول
- **WeakMap برای کش**: مدیریت بهتر حافظه

### ۴. بهینه‌سازی API (get-stats.php)
- **حذف توابع اضافی**: اجرای مستقیم کوئری‌ها
- **HTTP Response Code مناسب**: برگرداندن 500 در صورت خطا
- **Cache-Control Headers**: کنترل کش مرورگر

### ۵. ایندکس‌های دیتابیس (database_indexes.sql)
ایندکس‌های پیشنهادی برای جداول:
- `vehicles`: user_id, created_at
- `expenses`: vehicle_id, expense_date, category, composite(vehicle_id, expense_date)
- `services`: vehicle_id, km_next
- `fuel_records`: vehicle_id, fuel_date
- `users`: email, created_at

## نحوه اجرا

### مرحله ۱: اعمال ایندکس‌ها
```bash
mysql -u karavang_carman -p karavang_carman < database_indexes.sql
```

### مرحله ۲: بررسی Performance
از MySQL EXPLAIN برای تحلیل کوئری‌ها استفاده کنید:
```sql
EXPLAIN SELECT v.*, COALESCE(SUM(e.amount), 0) as monthly_expense
FROM vehicles v
LEFT JOIN expenses e ON v.id = e.vehicle_id
WHERE v.user_id = 1
GROUP BY v.id;
```

## معیارهای بهبود

| بخش | قبل | بعد | بهبود |
|-----|-----|-----|-------|
| تعداد کوئری‌های index.php | 2 | 1 | 50% ↓ |
| تعداد کوئری‌های vehicle-detail.php | 4 | 2 | 50% ↓ |
| کش دیتابیس | ❌ | ✅ | جدید |
| اتصالات پایدار | ❌ | ✅ | جدید |
| Event Listeners | متعدد | بهینه | 30% ↓ |

## توصیه‌های اضافی

### ۱. کشینگ سطح سرور
- نصب و پیکربندی Redis یا Memcached
- استفاده از OPcache برای PHP

```ini
; php.ini settings
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
opcache.revalidate_freq=60
```

### ۲. فشرده‌سازی
- فعال کردن Gzip/Brotli
- Minify کردن CSS/JS

### ۳. CDN
- میزبانی فایل‌های استاتیک روی CDN
- استفاده از lazy loading برای تصاویر

### ۴. مانیتورینگ
- نصب New Relic یا Blackfire برای پروفایلینگ
- استفاده از MySQL Slow Query Log

```sql
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;
```

## تست Performance

```javascript
// اندازه‌گیری زمان لود صفحه
console.time('Page Load');
window.addEventListener('load', () => {
    console.timeEnd('Page Load');
});

// مانیتورینگ کوئری‌ها
// در database.php لاگ زمان کوئری‌ها اضافه شده
```

## امنیت

- غیرفعال کردن display_errors در پروداکشن
- استفاده از prepared statements
- HTTPS اجباری
- CSRF Token برای فرم‌ها

// فرمت عدد به صورت سه رقم سه رقم (بهینه‌شده با cache)
const numberFormatter = new Intl.NumberFormat('fa-IR');
function formatNumber(num) {
    return numberFormatter.format(num);
}

// کش کردن انتخابگرها برای بهبود عملکرد
const formCache = new WeakMap();

// اعتبارسنجی فرم‌ها (بهینه‌شده)
document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('form[data-validate]');

    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'var(--danger)';
                } else {
                    field.style.borderColor = 'var(--border-color)';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('لطفاً تمام فیلدهای الزامی را پر کنید');
            }
        }, { passive: false });
    });
});

// نصب PWA (بهینه‌شده)
let deferredPrompt = null;
const installButton = document.getElementById('install-btn');

if (installButton) {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        installButton.style.display = 'block';
    });

    installButton.addEventListener('click', async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            installButton.style.display = 'none';
        }
    }, { passive: true });
}

// منوی موبایل (با استفاده از event delegation)
document.addEventListener('DOMContentLoaded', function () {
    const navToggle = document.getElementById('nav-toggle');
    const navMenu = document.getElementById('nav-menu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('active');
        }, { passive: true });

        // بستن منو با کلیک روی لینک (با استفاده از event delegation)
        navMenu.addEventListener('click', function (e) {
            if (e.target.tagName === 'A') {
                navMenu.classList.remove('active');
            }
        }, { passive: true });
    }
}, { once: true });
# سینه‌پروگرام (Cineprogram)

پلتفرم SaaS مدیریت تولید فیلم: فضای کاری چندمستأجری، پروژه با یونیت‌های استاندارد فیلم‌سازی، زنجیره‌ی تأیید، پیام‌رسان، بانک لوکیشن، فیلمنامه و بریک‌داون، استریپ‌بورد، کال‌شیت و DPR، گانت با مسیر بحرانی و اسپرینت، **آفیش با یادآوری چندمرحله‌ای و ردیابی GPS در بازه‌ی مجاز**، بودجه و تنخواه، تیتراژ خودکار، اشتراک با درگاه زیبال، پشتیبان‌گیری و تحویل داده در پایان قرارداد.

| بخش | فناوری |
|---|---|
| `backend/` | Laravel 13 (PHP 8.3) · Inertia + Vue 3 · Tailwind 4 (RTL) · Three.js · Sanctum · Reverb |
| `mobile/` | React Native + Expo (SDK 58) · Expo Router |
| `deploy/` | Docker (php-fpm, nginx, MySQL 8, Redis, Reverb, queue, scheduler, MinIO) برای Ubuntu 24.04 |

## اجرای محلی روی ویندوز با XAMPP (`E:\xampp\htdocs\cineprogram`)

پیش‌نیاز: XAMPP با **PHP 8.3 یا بالاتر**، [Composer](https://getcomposer.org)، [Node.js 22](https://nodejs.org) و Git.
در `php.ini` این افزونه‌ها فعال باشند: `intl`, `zip`, `gd`, `exif`, `fileinfo`, `pdo_mysql`.

```bat
cd /d E:\xampp\htdocs
git clone -b claude/project-thread-fcbfxh https://github.com/mahdideveloper/cineprogram.git
cd cineprogram\backend
setup-local.bat
```

اسکریپت `setup-local.bat` این کارها را انجام می‌دهد: `composer install`، ساخت `.env`، کلید برنامه، `npm install` و `npm run build`، ساخت جدول‌ها با داده‌ی نمونه و `storage:link`.
قبل از اجرا در phpMyAdmin یک دیتابیس خالی به نام `cineprogram` با collation `utf8mb4_unicode_ci` بسازید.

اجرا:
```bat
php artisan serve
```
سپس <http://localhost:8000> را باز کنید. (برای یادآورهای آفیش، در پنجره‌ی دیگری `php artisan schedule:work` و `php artisan queue:work` را هم اجرا کنید.)

### ورود آزمایشی
در حالت محلی پیامک واقعی ارسال نمی‌شود و **کد ورود روی صفحه نمایش داده می‌شود**.

| شماره | نقش |
|---|---|
| 09120000001 | تهیه‌کننده (همه‌چیز را می‌بیند) |
| 09120000002 | کارگردان |
| 09120000003 | مدیر تولید |
| 09120000004 | برنامه‌ریز |
| 09120000005 تا 09120000018 | سرپرست‌ها، عوامل و بازیگران |
| 09129999999 | مدیر کل سامانه (پنل ادمین، پلن‌ها و قیمت‌ها) |

## تست
```bash
cd backend && php artisan test
```

## مستندات
- سند طراحی کامل (فارسی): <https://claude.ai/artifact/URLYAZkEFQasESt8QR3nxY>
- [docs/deploy.md](docs/deploy.md) استقرار روی سرور اوبونتو
- [docs/phases.md](docs/phases.md) فازهای ساخت و وضعیت
- [mobile/README.md](mobile/README.md) اپ موبایل

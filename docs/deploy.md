# استقرار روی سرور Ubuntu 24.04

همه‌چیز (کد، دیتابیس، فایل‌ها و پشتیبان‌ها) روی سرور خودتان می‌ماند؛ هیچ سرویس ذخیره‌سازی ایرانی یا خارجی دیگری لازم نیست. فایل‌ها در MinIO (سازگار با S3) روی همان سرور ذخیره می‌شوند.

## ۱. DNS
- رکورد `A` برای `cineprogram.ir` و `*.cineprogram.ir` به IP سرور.
- هر فضای کاری زیردامنه‌ی خودش را دارد (مثلاً `noor.cineprogram.ir`).

## ۲. راه‌اندازی اولیه (یک بار)
```bash
ssh root@SERVER
git clone -b claude/project-thread-fcbfxh https://github.com/mahdideveloper/cineprogram.git /opt/cineprogram
sudo bash /opt/cineprogram/deploy/setup-ubuntu.sh cineprogram.ir you@example.com
```
این اسکریپت Docker، فایروال، swap، منطقه‌ی زمانی تهران و گواهی wildcard لتس‌انکریپت (با رکورد TXT در DNS) را آماده می‌کند و یک `.env` تولیدی با رمزهای تصادفی می‌سازد.

سپس در `/opt/cineprogram/backend/.env` این‌ها را پر کنید:
- `SMSIR_API_KEY`, `SMSIR_LINE_NUMBER`, `SMSIR_OTP_TEMPLATE_ID` (پنل sms.ir، قالب با پارامتر `CODE`)
- `ZIBAL_MERCHANT` (کد مرچنت زیبال)
- `SUPER_ADMIN_PHONE` (شماره‌ی مدیر کل)

و اجرا:
```bash
bash /opt/cineprogram/deploy/deploy.sh --first
```

## ۳. به‌روزرسانی
```bash
bash /opt/cineprogram/deploy/deploy.sh
```
یا خودکار با GitHub Actions: در تنظیمات مخزن، `secrets.DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY` و متغیر `vars.DEPLOY_ENABLED=true` را تعریف کنید. هر push پس از قبولی تست‌ها مستقر می‌شود.

## سرویس‌ها (`deploy/docker-compose.prod.yml`)
| سرویس | کار |
|---|---|
| app | php-fpm؛ هنگام شروع migrate و cache |
| nginx | TLS، فایل‌های استاتیک، پروکسی وب‌سوکت `/app` به Reverb |
| queue | خروجی‌ها و پشتیبان‌ها، اعلان‌ها |
| scheduler | هر دقیقه یادآور و پیگیری آفیش؛ ۰۰:۱۰ اشتراک‌ها؛ ۰۰:۲۰ پایان قراردادها؛ ۰۳:۰۰ پشتیبان کامل سیستم |
| reverb | پیام‌رسان و نقشه‌ی زنده‌ی حضور |
| mysql / redis / minio | داده، صف و کش، فایل‌ها |

کنسول MinIO فقط از طریق تونل SSH: `ssh -L 9001:127.0.0.1:9001 root@SERVER` سپس <http://localhost:9001>.

## پشتیبان و پایان قرارداد
- هر مشتری از «پشتیبان و خروجی» فایل ZIP کامل پروژه یا فضای کاری را می‌گیرد (JSON داده‌ها + همه‌ی فایل‌ها + `index.html` قابل مرور).
- مدیر کل از «پنل ادمین ← پشتیبان سیستم» از همه‌ی پروژه‌ها پشتیبان می‌گیرد و بازیابی می‌کند؛ هر شب هم خودکار انجام می‌شود.
- در پایان قرارداد، فضای کاری خودکار فقط‌خواندنی می‌شود و خروجی کامل ساخته و لینکش برای مالک ارسال می‌شود (لینک تا `EXPORT_GRACE_DAYS` روز معتبر است). داده‌ها خودکار حذف نمی‌شوند؛ حذف نهایی فقط با تصمیم مدیر کل انجام می‌شود.

## دامنه‌ی .com
بعداً `cineprogram.com` را به `CENTRAL_DOMAINS` و `server_name` در `deploy/nginx/cineprogram.conf` اضافه کنید و گواهی را با `-d cineprogram.com -d '*.cineprogram.com'` بگیرید.

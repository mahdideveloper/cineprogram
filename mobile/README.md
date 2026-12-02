# اپ موبایل سینه‌پروگرام (React Native + Expo)

اپ عوامل برای **آفیش**: دیدن ساعت حضور، تأیید یا اعلام مشکل، ارسال موقعیت در پس‌زمینه فقط در بازه‌ی آفیش (با رضایت)، اعلان پوش، و پیام‌رسان پروژه.

## اجرا
```bash
npm install
npx expo start          # Expo Go برای دیدن صفحه‌ها
npx expo run:android    # ساخت توسعه (ردیابی پس‌زمینه و پوش در Expo Go کار نمی‌کند)
```
- آدرس API در `app.json` → `expo.extra.apiUrl` است (پیش‌فرض شبیه‌ساز اندروید: `http://10.0.2.2:8000/api/v1`). در صفحه‌ی ورود هم با «تنظیم آدرس سرور» قابل تغییر است؛ مثلاً `http://192.168.1.10:8000/api/v1` برای گوشی واقعی در همان شبکه (سرور لاراول را با `php artisan serve --host=0.0.0.0` اجرا کنید).
- در حالت محلی (SMS_DRIVER=log) کد ورود خودکار در فیلد قرار می‌گیرد.
- برای پوش: `npx eas-cli@latest init` و قرار دادن projectId در `extra.eas.projectId`.

## ساخت نسخه‌ی نصبی
```bash
npx eas-cli@latest build -p android --profile preview   # APK
npx eas-cli@latest build -p ios --profile production
```

## ساختار
- `src/app/` صفحه‌ها (Expo Router): ورود، آفیش‌های من، پیام‌ها، حساب.
- `src/lib/tracking.ts` تسک پس‌زمینه‌ی موقعیت؛ فقط بین `window.from` و `window.to` و تا رسیدن (ژئوفنس سمت سرور) فعال است.
- `src/lib/api.ts` کلاینت API با توکن Sanctum و هدر `X-Tenant`.

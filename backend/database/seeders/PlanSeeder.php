<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** Starting plans. Prices and limits are edited by the super admin afterwards (nothing is hard-coded in the app). */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $all = ['gantt', 'kanban', 'stripboard', 'call_sheet', 'call_time', 'budget', 'mobile', 'custom_domain', 'unit_modules', 'backups'];
        $plans = [
            ['key' => 'short', 'title' => 'فیلم کوتاه', 'tagline' => 'برای تیم‌های کوچک و پروژه‌های کوتاه', 'price_monthly' => 990000, 'price_yearly' => 9900000, 'trial_days' => 14, 'sort' => 1,
                'limits' => ['projects' => 1, 'users' => 25, 'storage_gb' => 20, 'sms_per_month' => 300, 'backups_per_month' => 2],
                'modules' => ['kanban', 'call_sheet', 'call_time', 'mobile'],
                'features' => ['۱ پروژه‌ی فعال', 'تا ۲۵ نفر عوامل', 'پیام‌رسان و تیکت', 'کال‌شیت و آفیش', '۲۰ گیگ فضای فایل']],
            ['key' => 'feature', 'title' => 'سینمایی', 'tagline' => 'همه‌چیز برای یک فیلم بلند یا سریال', 'price_monthly' => 2900000, 'price_yearly' => 29000000, 'trial_days' => 14, 'sort' => 2, 'is_highlighted' => true,
                'limits' => ['projects' => 3, 'users' => 150, 'storage_gb' => 200, 'sms_per_month' => 3000, 'backups_per_month' => 8],
                'modules' => array_values(array_diff($all, ['custom_domain'])),
                'features' => ['۳ پروژه‌ی هم‌زمان', 'تا ۱۵۰ نفر عوامل', 'گانت، استریپ‌بورد، اسکرام', 'ردیابی GPS آفیش', 'بودجه و تنخواه', 'ماژول‌های اختصاصی واحدها']],
            ['key' => 'studio', 'title' => 'استودیو', 'tagline' => 'برای شرکت‌های تولید با چند پروژه', 'price_monthly' => 7900000, 'price_yearly' => 79000000, 'trial_days' => 14, 'sort' => 3,
                'limits' => ['projects' => 20, 'users' => 1000, 'storage_gb' => 2000, 'sms_per_month' => 20000, 'backups_per_month' => 30],
                'modules' => $all,
                'features' => ['۲۰ پروژه', 'عوامل نامحدود عملاً', 'دامنه‌ی اختصاصی', 'پشتیبان‌گیری روزانه', 'پشتیبانی اولویت‌دار']],
        ];
        foreach ($plans as $p) {
            Plan::updateOrCreate(['key' => $p['key']], $p + ['is_public' => true, 'is_highlighted' => false]);
        }
    }
}

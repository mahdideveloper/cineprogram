<?php

/*
 | Default unit template copied into every new project (spec section 5).
 | stages: pre | production | post. creative: visible on the director dashboard.
 | head: unit head role. groups: sub-group title => [sub-group head, member roles...].
 | Producers and unit heads can add, rename or remove all of these per project.
 */
return [
    ['key' => 'producing', 'title' => 'تهیه‌کنندگی', 'stages' => ['pre', 'production', 'post'], 'color' => '#f59e0b', 'icon' => 'crown', 'creative' => false,
        'head' => 'تهیه‌کننده', 'groups' => ['دفتر تهیه‌کننده' => ['مجری طرح', 'تهیه‌کننده‌ی همکار', 'دستیار تهیه‌کننده']]],
    ['key' => 'writing', 'title' => 'نویسندگی و فیلمنامه', 'stages' => ['pre'], 'color' => '#a855f7', 'icon' => 'pen', 'creative' => true,
        'head' => 'نویسنده‌ی اصلی', 'groups' => ['تیم نویسندگی' => ['نویسنده‌ی همکار', 'مشاور فیلمنامه', 'ویراستار']]],
    ['key' => 'production_management', 'title' => 'مدیریت تولید و برنامه‌ریزی', 'stages' => ['pre', 'production'], 'color' => '#0ea5e9', 'icon' => 'calendar', 'creative' => false,
        'head' => 'مدیر تولید', 'groups' => [
            'برنامه‌ریزی' => ['برنامه‌ریز', 'دستیار مدیر تولید'],
            'تدارکات' => ['مدیر تدارکات', 'تدارکاتچی'],
            'لوکیشن' => ['مدیر لوکیشن', 'لوکیشن‌یاب', 'هماهنگ‌کننده‌ی مجوز'],
            'ترابری' => ['مدیر ترابری', 'راننده'],
            'پذیرایی و اسکان' => ['مسئول پذیرایی و اسکان'],
        ]],
    ['key' => 'accounting', 'title' => 'حسابداری', 'stages' => ['pre', 'production', 'post'], 'color' => '#22c55e', 'icon' => 'wallet', 'creative' => false,
        'head' => 'مدیر مالی', 'groups' => ['امور مالی' => ['حسابدار', 'مسئول تنخواه', 'مسئول قراردادها']]],
    ['key' => 'directing', 'title' => 'کارگردانی', 'stages' => ['pre', 'production', 'post'], 'color' => '#ef4444', 'icon' => 'megaphone', 'creative' => true,
        'head' => 'کارگردان', 'groups' => [
            'دستیاران' => ['دستیار اول کارگردان', 'دستیار دوم کارگردان', 'دستیار سوم کارگردان'],
            'صحنه' => ['منشی صحنه', 'مدیر صحنه', 'مسئول سیاهی‌لشکر'],
        ]],
    ['key' => 'casting', 'title' => 'کستینگ', 'stages' => ['pre'], 'color' => '#ec4899', 'icon' => 'users', 'creative' => true,
        'head' => 'مدیر انتخاب بازیگر', 'groups' => ['کستینگ' => ['دستیار کستینگ', 'هماهنگ‌کننده‌ی بازیگران', 'مربی بازیگری']]],
    ['key' => 'cast', 'title' => 'بازیگران', 'stages' => ['pre', 'production'], 'color' => '#f43f5e', 'icon' => 'star', 'creative' => true,
        'head' => 'هماهنگ‌کننده‌ی بازیگران', 'groups' => ['بازیگران' => ['بازیگر اصلی', 'بازیگر مکمل', 'بازیگر کودک', 'بدل', 'سیاهی‌لشکر']]],
    ['key' => 'locations', 'title' => 'لوکیشن', 'stages' => ['pre', 'production'], 'color' => '#14b8a6', 'icon' => 'map', 'creative' => false,
        'head' => 'مدیر لوکیشن', 'groups' => ['لوکیشن‌یابی' => ['لوکیشن‌یاب', 'هماهنگ‌کننده‌ی مجوز']]],
    ['key' => 'art', 'title' => 'طراحی صحنه و دکور', 'stages' => ['pre', 'production'], 'color' => '#d97706', 'icon' => 'brush', 'creative' => true,
        'head' => 'طراح صحنه', 'groups' => [
            'طراحی' => ['دستیار طراح', 'مدیر هنری'],
            'دکور' => ['دکوراتور', 'سازنده‌ی دکور', 'نقاش', 'نجار'],
            'وسایل صحنه' => ['مسئول وسایل صحنه', 'دستیار وسایل'],
        ]],
    ['key' => 'costume', 'title' => 'طراحی لباس', 'stages' => ['pre', 'production'], 'color' => '#8b5cf6', 'icon' => 'shirt', 'creative' => true,
        'head' => 'طراح لباس', 'groups' => ['لباس' => ['دستیار طراح لباس', 'دوزنده', 'مسئول لباس سر صحنه', 'مسئول انبار لباس']]],
    ['key' => 'makeup', 'title' => 'گریم و چهره‌پردازی', 'stages' => ['pre', 'production'], 'color' => '#fb7185', 'icon' => 'sparkles', 'creative' => true,
        'head' => 'طراح گریم', 'groups' => ['گریم' => ['گریمور اصلی', 'دستیار گریم', 'آرایشگر مو', 'گریم افکت (پروتز)']]],
    ['key' => 'camera', 'title' => 'فیلمبرداری', 'stages' => ['pre', 'production'], 'color' => '#3b82f6', 'icon' => 'camera', 'creative' => true,
        'head' => 'مدیر فیلمبرداری', 'groups' => [
            'دوربین' => ['اپراتور دوربین', 'فوکوس‌کش', 'دستیار دوم دوربین'],
            'تجهیزات ویژه' => ['اپراتور استدیکم', 'اپراتور پهپاد'],
            'داده' => ['DIT', 'تصویربردار پشت صحنه'],
        ]],
    ['key' => 'lighting', 'title' => 'نور', 'stages' => ['production'], 'color' => '#facc15', 'icon' => 'bulb', 'creative' => true,
        'head' => 'گافر', 'groups' => ['نورپردازی' => ['بست‌بوی', 'نورپرداز', 'مسئول ژنراتور و برق']]],
    ['key' => 'grip', 'title' => 'ادوات (گریپ)', 'stages' => ['production'], 'color' => '#64748b', 'icon' => 'wrench', 'creative' => false,
        'head' => 'کی‌گریپ', 'groups' => ['گریپ' => ['بست‌بوی گریپ', 'اپراتور دالی و کرین']]],
    ['key' => 'sound', 'title' => 'صدا', 'stages' => ['production'], 'color' => '#06b6d4', 'icon' => 'mic', 'creative' => true,
        'head' => 'صدابردار', 'groups' => ['صدابرداری' => ['بوم‌من', 'دستیار صدا (وایرلس)']]],
    ['key' => 'sfx_stunts', 'title' => 'جلوه‌های ویژه میدانی و بدلکاری', 'stages' => ['pre', 'production'], 'color' => '#f97316', 'icon' => 'flame', 'creative' => false,
        'head' => 'سرپرست SFX', 'groups' => [
            'SFX' => ['تکنیسین انفجار و آتش', 'مسئول باران و دود'],
            'بدلکاری' => ['هماهنگ‌کننده‌ی بدلکاری', 'بدلکار'],
        ]],
    ['key' => 'safety', 'title' => 'ایمنی و بهداری', 'stages' => ['production'], 'color' => '#10b981', 'icon' => 'shield', 'creative' => false,
        'head' => 'مسئول ایمنی', 'groups' => ['ایمنی' => ['امدادگر', 'آتش‌نشان']]],
    ['key' => 'stills', 'title' => 'عکاسی و رسانه', 'stages' => ['production', 'post'], 'color' => '#a3a3a3', 'icon' => 'image', 'creative' => false,
        'head' => 'عکاس', 'groups' => ['رسانه' => ['فیلمبردار پشت صحنه', 'مسئول شبکه‌های اجتماعی']]],
    ['key' => 'editing', 'title' => 'تدوین', 'stages' => ['post'], 'color' => '#6366f1', 'icon' => 'scissors', 'creative' => true,
        'head' => 'تدوینگر', 'groups' => ['تدوین' => ['دستیار تدوین', 'هماهنگ‌کننده‌ی پس‌تولید']]],
    ['key' => 'color', 'title' => 'اصلاح رنگ', 'stages' => ['post'], 'color' => '#e879f9', 'icon' => 'palette', 'creative' => true,
        'head' => 'کالریست', 'groups' => ['رنگ' => ['دستیار کالریست']]],
    ['key' => 'vfx', 'title' => 'جلوه‌های بصری (VFX)', 'stages' => ['pre', 'post'], 'color' => '#22d3ee', 'icon' => 'cube', 'creative' => true,
        'head' => 'سرپرست VFX', 'groups' => ['VFX' => ['تولیدکننده‌ی VFX', 'کامپوزیتور', 'طراح سه‌بعدی', 'روتوسکوپ']]],
    ['key' => 'post_sound', 'title' => 'صداگذاری و میکس', 'stages' => ['post'], 'color' => '#2dd4bf', 'icon' => 'wave', 'creative' => true,
        'head' => 'طراح صدا', 'groups' => [
            'صداگذاری' => ['صداگذار', 'فولی‌آرتیست', 'میکسر'],
            'دوبلاژ' => ['مدیر دوبلاژ', 'گوینده'],
        ]],
    ['key' => 'music', 'title' => 'موسیقی', 'stages' => ['post'], 'color' => '#c084fc', 'icon' => 'music', 'creative' => true,
        'head' => 'آهنگساز', 'groups' => ['موسیقی' => ['تنظیم‌کننده', 'نوازنده', 'ناظر موسیقی']]],
    ['key' => 'titles', 'title' => 'تیتراژ و زیرنویس', 'stages' => ['post'], 'color' => '#94a3b8', 'icon' => 'text', 'creative' => false,
        'head' => 'هماهنگ‌کننده‌ی پس‌تولید', 'groups' => ['تیتراژ' => ['طراح تیتراژ', 'مترجم زیرنویس']]],
    ['key' => 'distribution', 'title' => 'پخش و تبلیغات', 'stages' => ['post'], 'color' => '#f472b6', 'icon' => 'rocket', 'creative' => false,
        'head' => 'مدیر پخش', 'groups' => ['تبلیغات' => ['طراح پوستر', 'تیزرساز', 'مسئول جشنواره‌ها', 'مسئول روابط‌عمومی']]],
];

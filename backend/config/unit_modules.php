<?php

/*
 | Unit-specific modules (spec section 6). Each module is a small, config-driven
 | record list stored in module_records.data, with a form generated from
 | "fields". Field types: text, textarea, number, date, time, select, scene, member, rating, bool.
 | by_unit: modules switched on by default when a project is created.
 | Producers can switch modules on/off per unit in project settings.
 */
return [
    'modules' => [
        'casting_board' => ['title' => 'تست بازیگری', 'icon' => 'star', 'columns' => ['role', 'audition_on', 'rating', 'decision'], 'fields' => [
            'role' => ['type' => 'text', 'label' => 'نقش'],
            'audition_on' => ['type' => 'date', 'label' => 'تاریخ تست'],
            'rating' => ['type' => 'rating', 'label' => 'امتیاز'],
            'decision' => ['type' => 'select', 'label' => 'نتیجه', 'options' => ['در انتظار', 'فراخوان دوم', 'انتخاب', 'رد']],
            'notes' => ['type' => 'textarea', 'label' => 'یادداشت'],
        ]],
        'continuity' => ['title' => 'راکورد (گریم، لباس، صحنه)', 'icon' => 'camera', 'columns' => ['scene', 'character', 'look'], 'fields' => [
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'character' => ['type' => 'text', 'label' => 'کاراکتر'],
            'look' => ['type' => 'text', 'label' => 'لوک / شماره‌ی لباس'],
            'notes' => ['type' => 'textarea', 'label' => 'جزئیات راکورد'],
        ]],
        'props' => ['title' => 'اکسسوار و دکور', 'icon' => 'box', 'columns' => ['category', 'scene', 'source', 'cost'], 'fields' => [
            'category' => ['type' => 'select', 'label' => 'دسته', 'options' => ['اکسسوار صحنه', 'اکسسوار دستی', 'دکور', 'خودرو', 'حیوان']],
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'source' => ['type' => 'select', 'label' => 'تأمین', 'options' => ['خرید', 'اجاره', 'ساخت', 'موجود']],
            'cost' => ['type' => 'number', 'label' => 'هزینه (تومان)'],
            'notes' => ['type' => 'textarea', 'label' => 'توضیحات'],
        ]],
        'camera_report' => ['title' => 'گزارش دوربین', 'icon' => 'camera', 'columns' => ['roll', 'scene', 'take', 'lens', 'circled'], 'fields' => [
            'roll' => ['type' => 'text', 'label' => 'کارت / رول'],
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'take' => ['type' => 'number', 'label' => 'برداشت'],
            'lens' => ['type' => 'text', 'label' => 'لنز'],
            'circled' => ['type' => 'bool', 'label' => 'برداشت منتخب'],
            'notes' => ['type' => 'textarea', 'label' => 'یادداشت'],
        ]],
        'sound_report' => ['title' => 'گزارش صدا', 'icon' => 'mic', 'columns' => ['roll', 'scene', 'take', 'tracks'], 'fields' => [
            'roll' => ['type' => 'text', 'label' => 'رول'],
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'take' => ['type' => 'number', 'label' => 'برداشت'],
            'tracks' => ['type' => 'text', 'label' => 'ترک‌ها'],
            'notes' => ['type' => 'textarea', 'label' => 'یادداشت (وایلد، نویز...)'],
        ]],
        'script_notes' => ['title' => 'یادداشت منشی صحنه', 'icon' => 'script', 'columns' => ['scene', 'take', 'timecode', 'circled'], 'fields' => [
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'take' => ['type' => 'number', 'label' => 'برداشت'],
            'timecode' => ['type' => 'text', 'label' => 'تایم‌کد'],
            'circled' => ['type' => 'bool', 'label' => 'منتخب'],
            'notes' => ['type' => 'textarea', 'label' => 'راکورد و دیالوگ'],
        ]],
        'equipment' => ['title' => 'تجهیزات', 'icon' => 'box', 'columns' => ['qty', 'vendor', 'return_on'], 'fields' => [
            'qty' => ['type' => 'number', 'label' => 'تعداد'],
            'vendor' => ['type' => 'text', 'label' => 'تأمین‌کننده'],
            'return_on' => ['type' => 'date', 'label' => 'تاریخ برگشت'],
            'notes' => ['type' => 'textarea', 'label' => 'توضیحات'],
        ]],
        'safety' => ['title' => 'ایمنی و حوادث', 'icon' => 'shield', 'columns' => ['kind', 'date', 'severity'], 'fields' => [
            'kind' => ['type' => 'select', 'label' => 'نوع', 'options' => ['چک‌لیست ایمنی', 'حادثه', 'شبه‌حادثه', 'مجوز آتش و انفجار']],
            'date' => ['type' => 'date', 'label' => 'تاریخ'],
            'severity' => ['type' => 'select', 'label' => 'شدت', 'options' => ['کم', 'متوسط', 'زیاد']],
            'notes' => ['type' => 'textarea', 'label' => 'شرح'],
        ]],
        'vfx_shots' => ['title' => 'شات‌های جلوه‌ی ویژه', 'icon' => 'sparkles', 'columns' => ['code', 'scene', 'vendor', 'due_on'], 'fields' => [
            'code' => ['type' => 'text', 'label' => 'کد شات'],
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'vendor' => ['type' => 'text', 'label' => 'استودیو'],
            'due_on' => ['type' => 'date', 'label' => 'موعد'],
            'notes' => ['type' => 'textarea', 'label' => 'شرح'],
        ]],
        'cuts' => ['title' => 'نسخه‌های تدوین', 'icon' => 'film', 'columns' => ['version', 'duration', 'date'], 'video' => true, 'fields' => [
            'version' => ['type' => 'text', 'label' => 'نسخه'],
            'duration' => ['type' => 'text', 'label' => 'مدت'],
            'date' => ['type' => 'date', 'label' => 'تاریخ'],
            'notes' => ['type' => 'textarea', 'label' => 'تغییرات'],
        ]],
        'music_cues' => ['title' => 'جدول قطعات موسیقی', 'icon' => 'music', 'columns' => ['cue', 'scene', 'duration', 'rights'], 'fields' => [
            'cue' => ['type' => 'text', 'label' => 'شماره قطعه'],
            'scene' => ['type' => 'scene', 'label' => 'سکانس'],
            'duration' => ['type' => 'text', 'label' => 'مدت'],
            'rights' => ['type' => 'select', 'label' => 'حق پخش', 'options' => ['اختصاصی', 'خریداری‌شده', 'در حال مذاکره']],
            'notes' => ['type' => 'textarea', 'label' => 'توضیحات'],
        ]],
        'transport' => ['title' => 'ترابری', 'icon' => 'map', 'columns' => ['vehicle', 'driver', 'date', 'route'], 'fields' => [
            'vehicle' => ['type' => 'text', 'label' => 'خودرو'],
            'driver' => ['type' => 'member', 'label' => 'راننده'],
            'date' => ['type' => 'date', 'label' => 'تاریخ'],
            'route' => ['type' => 'text', 'label' => 'مسیر'],
        ]],
        'catering' => ['title' => 'پذیرایی', 'icon' => 'users', 'columns' => ['date', 'meals', 'vendor'], 'fields' => [
            'date' => ['type' => 'date', 'label' => 'تاریخ'],
            'meals' => ['type' => 'number', 'label' => 'تعداد وعده'],
            'vendor' => ['type' => 'text', 'label' => 'تأمین‌کننده'],
            'notes' => ['type' => 'textarea', 'label' => 'رژیم‌های خاص'],
        ]],
        'contracts' => ['title' => 'قراردادها', 'icon' => 'stamp', 'columns' => ['party', 'amount', 'signed_on'], 'fields' => [
            'party' => ['type' => 'text', 'label' => 'طرف قرارداد'],
            'amount' => ['type' => 'number', 'label' => 'مبلغ (تومان)'],
            'signed_on' => ['type' => 'date', 'label' => 'تاریخ امضا'],
            'notes' => ['type' => 'textarea', 'label' => 'شرایط'],
        ]],
        'deliverables' => ['title' => 'تحویلی‌ها و جشنواره‌ها', 'icon' => 'globe', 'columns' => ['kind', 'due_on', 'destination'], 'fields' => [
            'kind' => ['type' => 'select', 'label' => 'نوع', 'options' => ['DCP', 'مستر', 'زیرنویس', 'پوستر', 'تریلر', 'ارسال جشنواره']],
            'due_on' => ['type' => 'date', 'label' => 'موعد'],
            'destination' => ['type' => 'text', 'label' => 'مقصد'],
            'notes' => ['type' => 'textarea', 'label' => 'توضیحات'],
        ]],
    ],
    'statuses' => ['open' => 'باز', 'in_progress' => 'در حال انجام', 'ready' => 'آماده', 'closed' => 'بسته'],
    'by_unit' => [
        'casting' => ['casting_board'],
        'cast' => ['continuity'],
        'costume' => ['continuity'],
        'makeup' => ['continuity'],
        'art' => ['props'],
        'camera' => ['camera_report', 'equipment'],
        'lighting' => ['equipment'],
        'grip' => ['equipment'],
        'sound' => ['sound_report', 'equipment'],
        'directing' => ['script_notes'],
        'safety' => ['safety'],
        'sfx_stunts' => ['safety'],
        'vfx' => ['vfx_shots'],
        'editing' => ['cuts'],
        'color' => ['cuts'],
        'post_sound' => ['cuts'],
        'music' => ['music_cues'],
        'production_management' => ['transport', 'catering'],
        'accounting' => ['contracts'],
        'distribution' => ['deliverables'],
    ],
];

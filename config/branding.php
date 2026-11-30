<?php

/*
| هوية المنتج: الاسم والوصف والألوان والشعار.
| غيّر الاسم من ملف .env بدون أي تعديل في الكود:
|   BRAND_NAME_AR="نبتة"
|   BRAND_NAME_EN="Nabta"
| ولتغيير الشعار ضع ملفات جديدة بنفس الأسماء داخل public/branding/
*/
return [
    'name_ar'    => env('BRAND_NAME_AR', 'نبتة'),
    'name_en'    => env('BRAND_NAME_EN', 'Nabta'),
    'tagline_ar' => env('BRAND_TAGLINE_AR', 'نظام إدارة الحضانات والمراكز التعليمية'),
    'tagline_en' => env('BRAND_TAGLINE_EN', 'Nursery & learning center management'),
    'color'      => env('BRAND_COLOR', '#0D9488'),
    'color_light'=> env('BRAND_COLOR_LIGHT', '#34D399'),
    'logo'       => 'branding/logo-mark.svg',
];

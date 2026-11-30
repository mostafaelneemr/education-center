<?php

/*
| هوية المنتج: الاسم والوصف والألوان والشعار.
| غيّر الاسم من ملف .env بدون أي تعديل في الكود:
|   BRAND_NAME_AR="حصّة"
|   BRAND_NAME_EN="Hessa"
| ولتغيير الشعار ضع ملفات جديدة بنفس الأسماء داخل public/branding/
*/
return [
    'name_ar'    => env('BRAND_NAME_AR', 'حصّة'),
    'name_en'    => env('BRAND_NAME_EN', 'Hessa'),
    'tagline_ar' => env('BRAND_TAGLINE_AR', 'نظام إدارة السناتر التعليمية'),
    'tagline_en' => env('BRAND_TAGLINE_EN', 'Education center management'),
    'color'      => env('BRAND_COLOR', '#4F46E5'),
    'color_light'=> env('BRAND_COLOR_LIGHT', '#818CF8'),
    'logo'       => 'branding/logo-mark.svg',
];

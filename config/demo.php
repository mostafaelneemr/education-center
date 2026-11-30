<?php

/*
| إعدادات نسخة الديمو التي يجربها العملاء المحتملون.
| فعّلها فقط على سيرفر الديمو عبر DEMO_MODE=true في ملف .env
*/
return [
    'enabled'  => env('DEMO_MODE', false),
    'email'    => env('DEMO_EMAIL', 'demo@demo.com'),
    'password' => env('DEMO_PASSWORD', 'demo1234'),
    // اتركها فارغة لتتبع عملة دولة المنشأة (EGP لمصر / SAR للسعودية)
    'currency' => env('DEMO_CURRENCY'),
];

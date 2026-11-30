<?php

return [
    'locales' => ['ro', 'ru'],
    'default_locale' => 'ro',

    // Staging copies (e.g. kazinst.md/nou) must not be indexed next to the live site.
    'noindex' => (bool) env('SHOP_NOINDEX', false),

    // Email of the protected super-admin account, created by the seeder / `php artisan kazinst:super-admin`.
    // Set once; afterwards the address can be changed directly in the users table (the is_super_admin flag stays).
    'super_admin_email' => env('SUPER_ADMIN_EMAIL', env('SEED_ADMIN_EMAIL')),
    'locale_names' => ['ro' => 'Română', 'ru' => 'Русский'],

    'currency' => 'MDL',

    // Where contact-form messages and new orders go when their recipient list in Settings is empty.
    'fallback_email' => 'info@kazinst.md',
    'per_page' => 24,
    'image_widths' => [160, 320, 480, 800, 1200],

    // Root category slug => complementary root category slugs ("complete your system" block on product pages).
    'complementary' => [
        'centrale' => ['kit-de-evacuare', 'termostate-si-stabilizatoare', 'pompe-si-vase-de-expansiune', 'robineti-si-conexiuni'],
        'boilere' => ['robineti-si-conexiuni', 'pompe-si-vase-de-expansiune', 'tevi-si-fitinguri'],
        'radiatoare' => ['robineti-si-conexiuni', 'tevi-si-fitinguri', 'centrale'],
        'podele-calde' => ['tevi-si-fitinguri', 'termostate-si-stabilizatoare', 'pompe-si-vase-de-expansiune'],
        'pompe-si-vase-de-expansiune' => ['robineti-si-conexiuni', 'tevi-si-fitinguri'],
        'arzatoare' => ['centrale', 'kit-de-evacuare', 'termostate-si-stabilizatoare'],
        'conditionere' => ['termostate-si-stabilizatoare', 'scule-piese-consumabile'],
        'kit-de-evacuare' => ['centrale', 'termostate-si-stabilizatoare'],
        'termostate-si-stabilizatoare' => ['centrale', 'podele-calde'],
        'robineti-si-conexiuni' => ['tevi-si-fitinguri', 'scule-piese-consumabile'],
        'tevi-si-fitinguri' => ['robineti-si-conexiuni', 'scule-piese-consumabile'],
        'scule-piese-consumabile' => ['tevi-si-fitinguri', 'robineti-si-conexiuni'],
    ],

    // Fallbacks for admin-editable settings (Admin → Setări overrides these).
    'defaults' => [
        'site_name' => 'Kazinst',
        'chat_operator_name' => 'Stanislav - Consultant Kazinst',
        'chat_operator_name_ru' => 'Станислав - Консультант Kazinst',
        'site_tagline' => 'Sisteme de încălzire, centrale termice și conditionere în Moldova',
        'phone_main' => '+373 22 866 877',
        'phone_mobile' => '+373 61 000 536',
        'phone_service' => '+373 61 000 537',
        'address' => 'mun. Chișinău, str. Lunca Bâcului 26/1',
        'address_ru' => 'мун. Кишинев, ул. Лунка Бычулуй 26/1',
        'email' => 'info@kazinst.md',
        'working_hours' => 'Luni–Vineri 08:00–18:00, Sâmbătă 08:00–14:00',
        'working_hours_ru' => 'Пн–Пт 08:00–18:00, Сб 08:00–14:00',
        'free_delivery_from' => '3000',
        'facebook_url' => 'https://www.facebook.com/Kazinst.md/',
        'instagram_url' => 'https://www.instagram.com/kazinstmd/',
        'telegram_url' => 'https://t.me/kazinst',
        'chat_enabled' => '1',
        'chat_greeting_ro' => 'Bună! Sunt asistentul Kazinst. Vă ajut să alegeți o centrală, un boiler sau orice altă piesă, sau să programați un tehnician.',
        'chat_greeting_ru' => 'Здравствуйте! Я ассистент Kazinst. Помогу подобрать котёл, бойлер или комплектующие, либо записать вас к мастеру.',
    ],

    'openai' => [
        'driver' => env('CHAT_DRIVER', 'auto'), // auto | openai | simulate | keyword
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4.1-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'max_messages_per_session' => 40,
    ],
];

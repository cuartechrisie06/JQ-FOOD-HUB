<?php

return [
    'default_max_bookings' => 2,
    'store_open_time' => '08:00',
    'store_close_time' => '18:00',
    'max_calendar_range_days' => 62,
    'max_admin_calendar_range_days' => 93,
    'max_report_range_days' => 366,
    'max_order_advance_days' => 90,
    'max_catering_advance_days' => 365,
    'max_pending_capacity_orders_per_user' => 2,
    'max_pending_capacity_orders_per_user_per_day' => 1,
    'max_pending_catering_bookings_per_user' => 3,
    'max_pending_catering_bookings_per_user_per_day' => 1,
    'owner_email' => env('OWNER_EMAIL', env('JQ_OWNER_EMAIL')),
    'owner_password' => env('OWNER_PASSWORD', env('JQ_OWNER_PASSWORD')),
    'owner_name' => env('OWNER_NAME', env('JQ_OWNER_NAME', 'JQ Food Hub Owner')),
    'owner_phone' => env('OWNER_PHONE', env('JQ_OWNER_PHONE', '')),
    'owner_address' => env('OWNER_ADDRESS', env('JQ_OWNER_ADDRESS', 'Villa Patricia Subd., Mankilam, Tagum City')),
    'promote_admin_emails' => env('PROMOTE_ADMIN_EMAILS', ''),

    // Shown on the checkout page when the customer picks E-Wallet / Bank Transfer.
    // Leave blank to show a generic "we will message you" note instead.
    'payments' => [
        'ewallet_name' => env('JQ_EWALLET_NAME', 'GCash'),
        'ewallet_number' => env('JQ_EWALLET_NUMBER'),
        'ewallet_account_name' => env('JQ_EWALLET_ACCOUNT_NAME', 'CravingsCY'),
        'ewallet_qr_image' => env('JQ_EWALLET_QR_IMAGE', 'images/gcash-qr.jpg'),
        'bank_name' => env('JQ_BANK_NAME'),
        'bank_account_number' => env('JQ_BANK_ACCOUNT_NUMBER'),
        'bank_account_name' => env('JQ_BANK_ACCOUNT_NAME'),
    ],
];

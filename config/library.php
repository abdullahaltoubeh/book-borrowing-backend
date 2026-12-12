<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Borrowing Rules
    |--------------------------------------------------------------------------
    |
    | Business limits enforced by the order validation layer.
    |
    */

    'max_items_per_order' => (int) env('LIBRARY_MAX_ITEMS_PER_ORDER', 10),

    'max_copies_per_book' => (int) env('LIBRARY_MAX_COPIES_PER_BOOK', 3),

    'max_borrow_days' => (int) env('LIBRARY_MAX_BORROW_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Return Reminders
    |--------------------------------------------------------------------------
    |
    | How many days before the return date the "due soon" reminder is sent,
    | and the daily time at which the scheduler runs the reminder command.
    |
    */

    'reminder_days_before' => (int) env('LIBRARY_REMINDER_DAYS_BEFORE', 3),

    'reminder_time' => env('LIBRARY_REMINDER_TIME', '09:00'),

    /*
    |--------------------------------------------------------------------------
    | Notification Channels
    |--------------------------------------------------------------------------
    |
    | Comma-separated channels every library notification is delivered on.
    | "database" feeds the in-app notification list. A push channel (e.g. FCM)
    | can be appended here once its channel class is installed.
    |
    */

    'notification_channels' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('LIBRARY_NOTIFICATION_CHANNELS', 'database')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    */

    'supported_locales' => ['ar', 'en'],

    /*
    |--------------------------------------------------------------------------
    | Default Admin (seeder)
    |--------------------------------------------------------------------------
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Library Owner'),
        'phone' => env('ADMIN_PHONE', '0999999999'),
        'password' => env('ADMIN_PASSWORD', 'Admin@12345'),
    ],

];

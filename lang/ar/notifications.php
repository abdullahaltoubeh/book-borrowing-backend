<?php

return [
    'new_order' => [
        'title' => 'طلب استعارة جديد',
        'body' => 'أرسل :name طلب استعارة جديد رقم :order_number يحتوي على :count كتاب.',
    ],
    'order_status_changed' => [
        'title' => 'تحديث حالة الطلب',
        'body' => 'تم تغيير حالة طلبك رقم :order_number إلى ":status".',
    ],
    'return_due_soon' => [
        'title' => 'اقتراب موعد الإرجاع',
        'body' => 'تبقى :days يوم لإرجاع كتاب «:book». موعد الإرجاع: :date.',
    ],
    'return_due_today' => [
        'title' => 'موعد الإرجاع اليوم',
        'body' => 'اليوم هو موعد إرجاع كتاب «:book».',
    ],
    'return_overdue' => [
        'title' => 'تجاوز موعد الإرجاع',
        'body' => 'تجاوزت موعد إرجاع كتاب «:book» بـ :days يوم. كان الموعد: :date.',
    ],
];
